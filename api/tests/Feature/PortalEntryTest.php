<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Attendance\Services\QrTokenService;
use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\Enums\MembershipStatus;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\MembershipPlan;
use App\Modules\Settings\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Member "scan to enter": the portal app scans the static gym-entrance QR
 * code and Laravel records the visit exactly the way the staff QR kiosk
 * does — same attendance rules, same Visit record, same open-visit feed.
 */
final class PortalEntryTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        // Self check-in behaviour is independent of the sign-in method. OTP
        // login is covered in MemberPortalTest, so use the plain phone login
        // here (several tests sign in repeatedly).
        $this->app->make(SettingsService::class)->update(['portal.phone_otp' => false]);

        $this->member = Member::query()->create([
            'code' => 'M-0001',
            'uuid' => 'portal-entry-uuid',
            'first_name' => 'Μαρία',
            'last_name' => 'Παπαδοπούλου',
            'email' => 'maria@portal.test',
            'phone' => '+30 697 123 4567',
            'status' => MemberStatus::Active,
            'joined_at' => today()->subMonth(),
        ]);

        $this->assignPortalPin($this->member);

        $plan = MembershipPlan::query()->create([
            'name' => 'Monthly Unlimited',
            'slug' => 'monthly-unlimited',
            'duration_days' => 30,
            'price_cents' => 4500,
            'is_active' => true,
        ]);

        Membership::query()->create([
            'member_id' => $this->member->id,
            'plan_id' => $plan->id,
            'status' => MembershipStatus::Active,
            'starts_at' => today()->subDays(5),
            'ends_at' => today()->addDays(25),
            'price_cents' => 4500,
            'vat_rate' => 24.0,
        ]);
    }

    #[Test]
    public function staff_can_fetch_the_static_gym_entrance_code(): void
    {
        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/attendance/gym-code')
            ->assertOk()
            ->assertJsonStructure(['data' => ['code']]);

        $code = $response->json('data.code');

        $this->assertStringStartsWith('MELG.', $code);
        $this->assertSame($code, $this->gymCode(), 'the entrance code is static — every call returns the same value');
    }

    #[Test]
    public function fetching_the_gym_code_requires_the_attendance_manage_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['attendance.view']), 'sanctum')
            ->getJson('/api/v1/attendance/gym-code')
            ->assertForbidden();
    }

    #[Test]
    public function a_member_scans_the_gym_code_and_the_visit_is_recorded_like_a_kiosk_scan(): void
    {
        $membership = Membership::query()->first();

        $this->withToken($this->portalToken())
            ->postJson('/api/v1/portal/entry', ['code' => $this->gymCode()])
            ->assertCreated()
            ->assertJsonPath('data.method', 'self_scan')
            ->assertJsonPath('data.checked_out_at', null);

        // The Visit row is written exactly like a staff-kiosk scan…
        $this->assertDatabaseHas('visits', [
            'member_id' => $this->member->id,
            'membership_id' => $membership->id,
            'method' => 'self_scan',
            'checked_out_at' => null,
            'created_by' => null,
        ]);

        // …so the staff side sees it in the open-visit feed and the counters.
        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/attendance/open')
            ->assertOk()
            ->assertJsonPath('data.visits.0.member.name', 'Μαρία Παπαδοπούλου')
            ->assertJsonPath('data.visits.0.method', 'self_scan')
            ->assertJsonPath('data.stats.visits_today', 1)
            ->assertJsonPath('data.stats.currently_inside', 1);
    }

    #[Test]
    public function only_the_gym_entrance_code_admits_a_self_check_in(): void
    {
        $rotating = $this->app->make(QrTokenService::class)->issue($this->member)['token'];

        foreach ([$rotating, $this->member->code, $this->member->uuid, 'random-garbage', 'MELG.not-a-valid-signature'] as $code) {
            $this->withToken($this->portalToken())
                ->postJson('/api/v1/portal/entry', ['code' => $code])
                ->assertStatus(422)
                ->assertJsonPath('code', 'domain_rule_violation');
        }

        $this->assertDatabaseCount('visits', 0);
    }

    #[Test]
    public function a_tampered_gym_code_is_rejected(): void
    {
        $code = $this->gymCode();
        $tampered = substr($code, 0, -4).'AAAA';

        $this->withToken($this->portalToken())
            ->postJson('/api/v1/portal/entry', ['code' => $tampered])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');

        $this->assertDatabaseCount('visits', 0);
    }

    #[Test]
    public function a_repeat_scan_to_enter_while_still_inside_is_ignored(): void
    {
        $this->withToken($this->portalToken())
            ->postJson('/api/v1/portal/entry', ['code' => $this->gymCode()])
            ->assertCreated()
            ->assertJsonPath('data.repeated', false);

        $this->travel(10)->seconds();

        $this->withToken($this->portalToken())
            ->postJson('/api/v1/portal/entry', ['code' => $this->gymCode()])
            ->assertCreated()
            ->assertJsonPath('data.repeated', true);

        $this->assertDatabaseCount('visits', 1);
        $this->assertDatabaseCount('entrance_logs', 1);
        $this->assertDatabaseMissing('entrance_logs', [
            'member_id' => $this->member->id,
            'validation_status' => 'invalid',
        ]);
    }

    #[Test]
    public function a_member_without_a_valid_membership_cannot_scan_to_enter(): void
    {
        Membership::query()->first()->update(['status' => MembershipStatus::Cancelled]);

        $this->withToken($this->portalToken())
            ->postJson('/api/v1/portal/entry', ['code' => $this->gymCode()])
            ->assertStatus(422);

        $this->assertDatabaseCount('visits', 0);
    }

    #[Test]
    public function the_staff_kiosk_rejects_the_gym_entrance_code(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => $this->gymCode(), 'method' => 'qr'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');

        $this->assertDatabaseCount('visits', 0);
    }

    #[Test]
    public function scan_requests_require_a_member_token(): void
    {
        $this->postJson('/api/v1/portal/entry', ['code' => $this->gymCode()])
            ->assertUnauthorized();
    }

    private function gymCode(): string
    {
        return $this->app->make(QrTokenService::class)->issueGymCode()['code'];
    }

    private function portalToken(): string
    {
        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin())
            ->json('data.token');
        $this->approvePortalDevices();

        return $token;
    }
}
