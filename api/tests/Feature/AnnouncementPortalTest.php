<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Members\Models\Enums\MemberStatus;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\Enums\MembershipStatus;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\MembershipPlan;
use App\Modules\Notifications\Models\Announcement;
use App\Modules\Notifications\Models\AnnouncementTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AnnouncementPortalTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function manager_publishes_a_portal_announcement_for_selected_member_groups(): void
    {
        $active = $this->memberWithPlan('active', today()->addDays(20));
        $expiring = $this->memberWithPlan('expiring', today()->addDays(5), '6970000002');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/announcements', [
                'title' => 'Λήξη συνδρομής',
                'body' => '<p>Η συνδρομή σας <strong>λήγει</strong>.</p><script>alert(1)</script>',
                'audiences' => ['expiring'],
                'published' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.audiences.0', 'expiring')
            ->assertJsonPath('data.published', true);

        $stored = Announcement::query()->first();
        $this->assertNotNull($stored);
        $this->assertStringNotContainsString('<script>', (string) $stored->body);
        $this->assertStringContainsString('<strong>λήγει</strong>', (string) $stored->body);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/announcements', [
                'title' => 'Κενά',
                'body' => 'Γεια&nbsp;σας',
                'audiences' => ['all'],
                'published' => false,
            ])
            ->assertCreated();

        $this->assertSame('Γεια σας', Announcement::query()->where('title', 'Κενά')->value('body'));

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/announcements', [
                'title' => 'Μορφή',
                'body' => '<p><span style="font-weight: bold">Έντονα</span> και <span style="font-style: italic">πλάγια</span></p><ul><li>Ένα</li></ul><p>🎉</p>',
                'audiences' => ['all'],
                'published' => false,
            ])
            ->assertCreated();

        $formatted = (string) Announcement::query()->where('title', 'Μορφή')->value('body');
        $this->assertStringContainsString('<strong>Έντονα</strong>', $formatted);
        $this->assertStringContainsString('<em>πλάγια</em>', $formatted);
        $this->assertStringContainsString('<ul>', $formatted);
        $this->assertStringContainsString('🎉', $formatted);

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($expiring))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Λήξη συνδρομής');

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($active))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    #[Test]
    public function drafts_stay_off_the_member_portal_and_templates_can_be_saved(): void
    {
        $member = $this->memberWithPlan('draft', today()->addDays(20));

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/announcements', [
                'title' => 'Πρόχειρο',
                'body' => '<p>Δεν έχει δημοσιευτεί.</p>',
                'audiences' => ['all'],
                'published' => false,
            ])
            ->assertCreated()
            ->assertJsonPath('data.published', false);

        $listed = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/announcements?include_inactive=1')
            ->assertOk()
            ->assertJsonPath('data.0.kind', 'welcome')
            ->json('data');

        $this->assertCount(2, $listed);
        $draft = collect($listed)->firstWhere('title', 'Πρόχειρο');
        $this->assertNotNull($draft);
        $this->assertSame('test-admin@melos.local', $draft['author']);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/announcement-templates', [
                'name' => 'Υπενθύμιση λήξης',
                'title' => 'Η συνδρομή λήγει',
                'body' => '<p>Πέρνα από τη ρεσεψιόν.</p>',
                'audiences' => ['expiring'],
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Υπενθύμιση λήξης');

        $this->assertSame(1, AnnouncementTemplate::query()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($member))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    #[Test]
    public function every_new_member_sees_the_colosseum_welcome_and_older_members_do_not(): void
    {
        $newMember = $this->memberWithPlan('welcome-new', today()->addDays(20), '6970000011');
        $newMember->forceFill(['joined_at' => today(), 'first_name' => 'Ελένη'])->save();

        $older = $this->memberWithPlan('welcome-old', today()->addDays(20), '6970000012');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/announcements?include_inactive=1')
            ->assertOk()
            ->assertJsonPath('data.0.kind', 'welcome')
            ->assertJsonPath('data.0.audiences.0', 'new')
            ->assertJsonPath('data.0.title', 'Καλώς ήρθες στο Colosseum');

        $this->assertSame(1, Announcement::query()->where('kind', 'welcome')->count());
        $this->assertStringContainsString('Colosseum', (string) Announcement::query()->where('kind', 'welcome')->value('body'));

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($newMember))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonPath('data.0.kind', 'welcome')
            ->assertJsonPath('data.0.title', 'Καλώς ήρθες, Ελένη');

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($older))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    #[Test]
    public function staff_can_delete_an_announcement_and_members_stop_seeing_it(): void
    {
        $member = $this->memberWithPlan('delete-me', today()->addDays(20), '6970000021');

        $created = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/announcements', [
                'title' => 'Προσωρινή',
                'body' => '<p>Θα σβηστεί.</p>',
                'audiences' => ['all'],
                'published' => true,
            ])
            ->assertCreated()
            ->json('data');

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($member))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Προσωρινή');

        $this->app['auth']->forgetGuards();
        $this->actingAs($this->adminUser(), 'sanctum')
            ->deleteJson('/api/v1/announcements/'.$created['id'])
            ->assertNoContent();

        $this->assertSoftDeleted('announcements', ['id' => $created['id']]);

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($member))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    #[Test]
    public function scheduled_announcements_stay_hidden_until_the_start_time(): void
    {
        $member = $this->memberWithPlan('scheduled', today()->addDays(20), '6970000022');

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/announcements', [
                'title' => 'Αύριο',
                'body' => '<p>Ξεκινά αύριο.</p>',
                'audiences' => ['all'],
                'published' => true,
                'published_at' => now()->addDay()->toIso8601String(),
                'expires_at' => now()->addDays(2)->toIso8601String(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Αύριο');

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($member))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->travelTo(now()->addDay()->addMinute());

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($member))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Αύριο');
    }

    #[Test]
    public function expired_announcements_are_deleted_from_staff_and_the_portal(): void
    {
        $member = $this->memberWithPlan('expired-news', today()->addDays(20), '6970000023');

        $created = $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/announcements', [
                'title' => 'Λήγει σύντομα',
                'body' => '<p>Μόνο για λίγο.</p>',
                'audiences' => ['all'],
                'published' => true,
                'published_at' => now()->toIso8601String(),
                'expires_at' => now()->addHour()->toIso8601String(),
            ])
            ->assertCreated()
            ->json('data');

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($member))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Λήγει σύντομα');

        $this->travelTo(now()->addHours(2));

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($member))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertSoftDeleted('announcements', ['id' => $created['id']]);

        $this->app['auth']->forgetGuards();
        $listed = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/announcements?include_inactive=1')
            ->assertOk()
            ->json('data');

        $this->assertNull(collect($listed)->firstWhere('title', 'Λήγει σύντομα'));
    }

    #[Test]
    public function deleting_the_welcome_announcement_does_not_recreate_it(): void
    {
        $newMember = $this->memberWithPlan('welcome-gone', today()->addDays(20), '6970000024');
        $newMember->forceFill(['joined_at' => today(), 'first_name' => 'Νίκος'])->save();

        $listed = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/announcements?include_inactive=1')
            ->assertOk()
            ->json('data');

        $welcome = collect($listed)->firstWhere('kind', 'welcome');
        $this->assertNotNull($welcome);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->deleteJson('/api/v1/announcements/'.$welcome['id'])
            ->assertNoContent();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/announcements?include_inactive=1')
            ->assertOk()
            ->assertJsonMissing(['kind' => 'welcome']);

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($newMember))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    #[Test]
    public function birthday_announcements_reach_only_members_born_on_the_start_day(): void
    {
        $birthday = $this->memberWithPlan('birthday-today', today()->addDays(20), '6970000031');
        $birthday->forceFill(['birth_date' => today()->subYears(28)->toDateString()])->save();

        $other = $this->memberWithPlan('birthday-other', today()->addDays(20), '6970000032');
        $other->forceFill(['birth_date' => today()->subYears(31)->subDay()->toDateString()])->save();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/announcements', [
                'title' => 'Χρόνια πολλά',
                'body' => '<p>Να τα εκατοστήσεις.</p>',
                'audiences' => ['birthday'],
                'published' => true,
                'published_at' => now()->toIso8601String(),
            ])
            ->assertCreated()
            ->assertJsonPath('data.audiences.0', 'birthday')
            ->assertJsonPath('data.recipient_count', 1);

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($birthday))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonPath('data.0.title', 'Χρόνια πολλά');

        $this->app['auth']->forgetGuards();
        $this->withToken($this->portalToken($other))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    #[Test]
    public function staff_only_announcements_stay_hidden_from_members(): void
    {
        $member = $this->memberWithPlan('staff-hide', today()->addDays(20));

        Announcement::query()->create([
            'title' => 'Staff only',
            'body' => 'Internal.',
            'audience' => 'staff',
            'is_active' => true,
            'published_at' => now(),
        ]);

        $this->withToken($this->portalToken($member))
            ->getJson('/api/v1/portal/announcements')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    private function memberWithPlan(string $suffix, mixed $endsAt, string $phone = '6970000001'): Member
    {
        $member = Member::query()->create([
            'code' => 'M-'.$suffix,
            'uuid' => 'announce-'.$suffix,
            'first_name' => 'Μέλος',
            'last_name' => $suffix,
            'email' => $suffix.'@portal.test',
            'phone' => $phone,
            'status' => MemberStatus::Active,
            'joined_at' => today()->subMonths(2),
        ]);

        $plan = MembershipPlan::query()->first() ?? MembershipPlan::query()->create([
            'name' => 'Monthly Unlimited',
            'slug' => 'monthly-unlimited',
            'duration_days' => 30,
            'price_cents' => 4500,
            'is_active' => true,
        ]);

        Membership::query()->create([
            'member_id' => $member->id,
            'plan_id' => $plan->id,
            'status' => MembershipStatus::Active,
            'starts_at' => today()->subDays(5),
            'ends_at' => $endsAt,
            'price_cents' => 4500,
            'vat_rate' => 24.0,
        ]);

        return $member;
    }

    private function portalToken(Member $member): string
    {
        $this->assignPortalPin($member);

        $token = $this->postJson('/api/v1/portal/login', $this->portalPhoneLogin(['phone' => $member->phone]))
            ->assertOk()
            ->json('data.token');
        $this->approvePortalDevices($member);

        return $token;
    }
}
