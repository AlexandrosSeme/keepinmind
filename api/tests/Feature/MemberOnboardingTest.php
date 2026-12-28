<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Attendance\Services\QrTokenService;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class MemberOnboardingTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function a_spreadsheet_creates_members_who_sign_in_with_their_phone(): void
    {
        $start = now()->subDays(10)->format('d/m/Y');
        $end = now()->addDays(20)->format('d/m/Y');
        $csv = implode("\n", [
            'Όνομα;Επώνυμο;Τηλέφωνο;Ημ. εγγραφής;Ημ. έναρξης πακέτου;Ημ. λήξης πακέτου',
            "Μαρία;Παπαδοπούλου;6971112233;01/01/2024;{$start};{$end}",
            'Γιάννης;Νικολάου;6971112233;01/01/2024;01/01/2020;01/06/2020',
            'Ελένη;Αλεξίου;6955551212;;;',
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->post('/api/v1/members/import', [
                'file' => UploadedFile::fake()->createWithContent('members.csv', $csv),
            ])
            ->assertOk()
            ->assertJsonPath('data.created', 2)
            ->assertJsonPath('data.skipped', 1);

        $this->assertDatabaseHas('users', ['phone' => '6971112233']);
        $this->assertSame(1, Membership::query()->count());

        $this->app['auth']->forgetGuards();

        $imported = Member::query()->whereHas('user', fn ($query) => $query->where('phone', '6971112233'))->first();
        $this->assertNotNull($imported);
        $this->assignPortalPin($imported);

        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['phone' => '6971112233']))
            ->assertOk()
            ->json('data.token');
        $this->approvePortalDevices($imported);

        $entry = $this->withToken($token)
            ->getJson('/api/v1/portal/qr-token')
            ->assertOk()
            ->json('data.token');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => $entry, 'method' => 'qr'])
            ->assertCreated();
    }

    #[Test]
    public function an_expired_imported_package_does_not_open_the_door(): void
    {
        $start = now()->subYear()->format('d/m/Y');
        $end = now()->subMonths(6)->format('d/m/Y');
        $csv = implode("\n", [
            'first name,last name,phone,start,end',
            "Nikos,Pappas,6980001122,{$start},{$end}",
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->post('/api/v1/members/import', [
                'file' => UploadedFile::fake()->createWithContent('members.csv', $csv),
            ])
            ->assertOk()
            ->assertJsonPath('data.created', 1);

        $this->app['auth']->forgetGuards();

        $imported = Member::query()->first();
        $this->assertNotNull($imported);
        $this->assignPortalPin($imported);

        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['phone' => '6980001122']))
            ->assertOk()
            ->json('data.token');
        $this->approvePortalDevices($imported);

        $entry = $this->withToken($token)
            ->getJson('/api/v1/portal/qr-token')
            ->assertOk()
            ->json('data.token');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => $entry, 'method' => 'qr'])
            ->assertStatus(422);
    }

    #[Test]
    public function someone_missing_from_the_list_can_open_the_portal_but_not_the_door(): void
    {
        $this->postJson('/api/v1/portal/register', $this->portalSignup('6940007788', [
            'health' => ['medication' => true, 'medication_note' => 'Αντιυπερτασικά'],
        ]))->assertCreated()
            ->assertJsonPath('data.member.first_name', 'Άννα')
            ->assertJsonPath('data.member.awaiting_approval', true)
            ->assertJsonPath('data.device.status', 'approved')
            ->assertJsonPath('data.device.kind', 'first');

        $stored = Member::query()->first();
        $this->assertSame('2001-04-12', $stored?->birth_date?->toDateString());
        $this->assertFalse($stored?->onboarding['health']['chest'] ?? true);
        $this->assertSame('Αντιυπερτασικά', $stored?->onboarding['health']['medication_note'] ?? null);
        $this->assertTrue($stored?->onboarding['consents']['rules'] ?? false);

        $this->assertSame(0, Membership::query()->count());

        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin([
            'phone' => '6940007788',
            'device_id' => 'signup-device',
        ]))
            ->assertOk()
            ->assertJsonPath('data.member.awaiting_approval', true)
            ->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/portal/me')
            ->assertOk()
            ->assertJsonPath('data.member.awaiting_approval', true)
            ->assertJsonPath('data.device.status', 'approved')
            ->assertJsonPath('data.device.kind', 'first');

        $entryAfterSignup = $this->withToken($token)->getJson('/api/v1/portal/qr-token')->assertOk()->json('data.token');
        $this->assertTrue(app(QrTokenService::class)->isRotatingToken($entryAfterSignup));

        $this->approvePortalDevices($stored);

        $entry = $this->withToken($token)->getJson('/api/v1/portal/qr-token')->assertOk()->json('data.token');
        $this->assertTrue(app(QrTokenService::class)->isRotatingToken($entry));

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => $entry, 'method' => 'qr'])
            ->assertStatus(422);

        $this->postJson('/api/v1/portal/register', $this->portalSignup('6940007788'))->assertStatus(409)
            ->assertJsonPath('code', 'already_registered');

        $this->postJson('/api/v1/portal/phone-check', ['phone' => '6940007788'])
            ->assertOk()
            ->assertJsonPath('data.registered', true);

        $this->assertSame(1, Member::query()->count());
    }

    #[Test]
    public function the_same_portal_session_sees_the_package_after_reception_assigns_it(): void
    {
        $this->postJson('/api/v1/portal/register', $this->portalSignup('6940007701'))
            ->assertCreated()
            ->assertJsonPath('data.member.awaiting_approval', true);

        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin([
            'phone' => '6940007701',
            'device_id' => 'signup-device',
        ]))
            ->assertOk()
            ->json('data.token');

        $this->withToken($token)
            ->getJson('/api/v1/portal/me')
            ->assertOk()
            ->assertJsonPath('data.member.awaiting_approval', true);

        $this->assertNull(
            $this->withToken($token)->getJson('/api/v1/portal/me')->json('data.member.membership'),
        );

        $plan = MembershipPlan::query()->create([
            'name' => '6-Month Unlimited',
            'slug' => 'six-month-unlimited',
            'duration_days' => 180,
            'price_cents' => 21000,
            'is_active' => true,
        ]);

        $member = Member::query()->whereHas('user', fn ($query) => $query->where('phone', '6940007701'))->firstOrFail();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/memberships', [
                'member_id' => $member->id,
                'plan_id' => $plan->id,
            ])
            ->assertCreated();

        $this->app['auth']->forgetGuards();

        $this->withToken($token)
            ->getJson('/api/v1/portal/me')
            ->assertOk()
            ->assertJsonPath('data.member.awaiting_approval', false)
            ->assertJsonPath('data.member.membership.plan', '6-Month Unlimited');
    }

    #[Test]
    public function a_yes_health_answer_needs_a_description(): void
    {
        $this->postJson('/api/v1/portal/register', $this->portalSignup('6940007799', [
            'health' => ['chest' => true],
        ]))->assertStatus(422);

        $this->postJson('/api/v1/portal/register', $this->portalSignup('6940007799', [
            'health' => ['chest' => true, 'chest_note' => 'Πίεση όταν ανεβαίνω σκάλες'],
        ]))->assertCreated();

        $stored = Member::query()->whereHas('user', fn ($query) => $query->where('phone', '6940007799'))->first();
        $this->assertSame('Πίεση όταν ανεβαίνω σκάλες', $stored?->onboarding['health']['chest_note'] ?? null);
        $this->assertSame('Πίεση όταν ανεβαίνω σκάλες', $stored?->onboarding['health']['cause'] ?? null);
    }

    #[Test]
    public function registration_can_see_from_the_first_step_that_a_phone_is_already_used(): void
    {
        $this->postJson('/api/v1/portal/phone-check', ['phone' => '6900001111'])
            ->assertOk()
            ->assertJsonPath('data.registered', false);

        $this->postJson('/api/v1/portal/register', $this->portalSignup('6900001111', [
            'home_phone' => '2109312578',
        ]))->assertCreated();

        $this->assertSame('2109312578', Member::query()->first()?->home_phone);

        $this->postJson('/api/v1/portal/phone-check', ['phone' => '6900001111'])
            ->assertOk()
            ->assertJsonPath('data.registered', true);

        $this->postJson('/api/v1/portal/register', $this->portalSignup('6900002222', [
            'home_phone' => '21093',
        ]))->assertStatus(422)
            ->assertJsonPath('errors.home_phone.0', 'Enter a valid phone number.');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function portalSignup(string $phone, array $overrides = []): array
    {
        $health = array_merge([
            'chest' => false,
            'breathing' => false,
            'dizzy' => false,
            'musculoskeletal' => false,
            'medication' => false,
            'exercise_allowed' => true,
        ], $overrides['health'] ?? []);
        unset($overrides['health']);

        return array_merge([
            'first_name' => 'Άννα',
            'last_name' => 'Γεωργίου',
            'phone' => $phone,
            'birth_date' => '2001-04-12',
            'pin' => '2580',
            'pin_confirmation' => '2580',
            'device_id' => 'signup-device',
            'health' => $health,
            'consents' => [
                'rules' => true,
                'declaration' => true,
                'contact' => true,
            ],
        ], $overrides);
    }
}
