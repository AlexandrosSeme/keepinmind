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

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/announcements?include_inactive=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.author', 'test-admin@melos.local');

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
            'joined_at' => today()->subMonth(),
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
