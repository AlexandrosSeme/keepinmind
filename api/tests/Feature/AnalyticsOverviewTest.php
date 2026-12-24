<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Analytics\Models\AppPageView;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\PortalDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AnalyticsOverviewTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function overview_includes_a_timeline_for_the_admin_charts(): void
    {
        AppPageView::query()->create([
            'session_key' => '11111111-1111-1111-1111-111111111111',
            'actor_kind' => 'staff',
            'path' => '/analytics',
            'created_at' => now(),
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/analytics/overview?period=today')
            ->assertOk()
            ->assertJsonPath('data.views', 1)
            ->assertJsonStructure([
                'data' => [
                    'timeline' => [
                        ['bucket', 'label', 'sessions', 'views'],
                    ],
                    'top_pages',
                    'staff_sessions',
                    'member_sessions',
                    'guest_sessions',
                ],
            ]);

        $timeline = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/analytics/overview?period=today')
            ->json('data.timeline');

        $this->assertNotEmpty($timeline);
        $this->assertSame(1, collect($timeline)->sum('views'));
        $this->assertSame(1, collect($timeline)->sum('sessions'));
    }

    #[Test]
    public function a_member_visit_detail_includes_their_sign_in_phones(): void
    {
        $member = Member::query()->create([
            'first_name' => 'Μανώλης',
            'last_name' => 'Σοβάς',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);

        PortalDevice::query()->create([
            'member_id' => $member->id,
            'device_uuid' => 'analytics-phone',
            'platform' => 'iOS',
            'browser' => 'Safari',
            'status' => PortalDevice::STATUS_PENDING,
            'last_used_at' => now(),
        ]);

        AppPageView::query()->create([
            'session_key' => '22222222-2222-2222-2222-222222222222',
            'actor_kind' => 'member',
            'member_id' => $member->id,
            'actor_name' => 'Μανώλης Σοβάς',
            'path' => '/member/app',
            'created_at' => now(),
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/analytics/sessions/22222222-2222-2222-2222-222222222222')
            ->assertOk()
            ->assertJsonPath('data.member.id', $member->id)
            ->assertJsonPath('data.member.devices.0.kind', 'first')
            ->assertJsonPath('data.member.devices.0.status', 'pending');
    }

    #[Test]
    public function overview_lists_people_who_opened_the_installed_app(): void
    {
        $member = Member::query()->create([
            'first_name' => 'Ειρήνη',
            'last_name' => 'Βασιλάκη',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);

        AppPageView::query()->create([
            'session_key' => '33333333-3333-3333-3333-333333333333',
            'actor_kind' => 'member',
            'user_id' => $member->user_id,
            'member_id' => $member->id,
            'actor_name' => 'Ειρήνη Βασιλάκη',
            'actor_role' => 'member',
            'member_code' => $member->code,
            'path' => '/member/app',
            'device' => 'mobile',
            'os' => 'iOS',
            'browser' => 'Safari',
            'standalone' => true,
            'created_at' => now(),
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/analytics/overview?period=today')
            ->assertOk()
            ->assertJsonPath('data.pwa.people', 1)
            ->assertJsonPath('data.pwa.members', 1)
            ->assertJsonPath('data.pwa.installs.0.name', 'Ειρήνη Βασιλάκη')
            ->assertJsonPath('data.pwa.installs.0.platform', 'ios')
            ->assertJsonPath('data.pwa.opened_in_period', 1);
    }

    #[Test]
    public function a_manager_cannot_read_the_visit_charts(): void
    {
        $this->actingAs($this->userWithPermissions(['members.view']), 'sanctum')
            ->getJson('/api/v1/analytics/overview?period=today')
            ->assertForbidden();
    }
}
