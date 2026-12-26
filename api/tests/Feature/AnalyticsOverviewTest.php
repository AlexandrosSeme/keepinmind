<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Analytics\Models\AppPageView;
use App\Modules\Analytics\Services\IpArea;
use App\Modules\Members\Models\Member;
use App\Modules\Portal\Models\PortalDevice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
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

    public function test_period_live_activity_and_privacy(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 21)->setTime(10, 0));
        $id = (string) Str::uuid();
        $this->postJson('/api/v1/analytics/page-views', [
            'session_key' => $id, 'path' => '/login', 'query' => 'secret=private',
        ])->assertCreated();
        $this->travel(6)->minutes();
        $this->postJson('/api/v1/analytics/pulse', ['session_key' => $id, 'seconds' => 25])->assertOk();
        $this->actingAs($this->adminUser(), 'sanctum');
        $this->getJson('/api/v1/analytics/sessions?period=live')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/analytics/sessions/'.$id)->assertOk()
            ->assertJsonPath('data.active_seconds', 25)->assertJsonPath('data.session.ip', '127.0.0.1')
            ->assertJsonMissing(['query' => 'secret=private']);
        $this->getJson('/api/v1/analytics/insights?period=2026-12-21:2026-12-21')->assertOk()
            ->assertJsonPath('current.active', 25)->assertJsonPath('heat.app_page_views.0.4', 1);
        $this->getJson('/api/v1/analytics/insights?period=2026-12-21:2026-11-21')->assertUnprocessable();
        $this->getJson('/api/v1/analytics/overview?period=12m')->assertOk()->assertJsonCount(12, 'data.timeline');
    }

    public function test_security_permissions_and_revocation(): void
    {
        $member = Member::create(['first_name' => 'Demo', 'last_name' => 'Person', 'status' => 'active', 'joined_at' => today()]);
        $token = $member->user->createToken('portal')->accessToken;
        $admin = $this->adminUser();
        $staff = $admin->createToken('staff')->accessToken;
        $this->actingAs($this->userWithPermissions(['members.view']), 'sanctum');
        $this->getJson('/api/v1/analytics/security')->assertForbidden();
        $this->getJson('/api/v1/analytics/insights')->assertForbidden();
        $this->deleteJson('/api/v1/analytics/access/'.$token->id)->assertForbidden();
        $this->actingAs($admin, 'sanctum');
        $this->getJson('/api/v1/analytics/members')->assertOk()->assertJsonCount(1, 'members.never');
        $this->getJson('/api/v1/analytics/security')->assertOk()->assertJsonPath('system', null)->assertJsonCount(1, 'tokens');
        $this->deleteJson('/api/v1/analytics/access/'.$staff->id)->assertForbidden();
        $this->deleteJson('/api/v1/analytics/access/'.$token->id)->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->id]);
        config(['analytics.operators' => [(string) $admin->id]]);
        $this->getJson('/api/v1/analytics/security')->assertOk()->assertJsonPath('operator', true)->assertJsonCount(1, 'tokens');
    }

    public function test_failed_login_is_recorded_without_credentials(): void
    {
        $this->postJson('/api/v1/auth/login', ['email' => 'test@example.org', 'password' => 'invalid']);
        $this->assertDatabaseHas('analytics_events', ['action' => 'login']);
        $this->actingAs($this->adminUser(), 'sanctum')->getJson('/api/v1/analytics/security')
            ->assertOk()->assertJsonPath('counts.failed', 1);
    }

    public function test_live_counts_and_page_search_use_one_row_per_session(): void
    {
        $admin = $this->adminUser();
        $id = (string) Str::uuid();
        foreach (['/login', '/dashboard'] as $path) {
            AppPageView::create([
                'session_key' => $id,
                'actor_kind' => $path === '/login' ? 'guest' : 'staff',
                'user_id' => $path === '/login' ? null : $admin->id,
                'path' => $path,
                'created_at' => now(),
            ]);
        }
        $this->actingAs($admin, 'sanctum');
        $this->getJson('/api/v1/analytics/sessions?period=live&search=login')
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('meta.audience.staff', 1)
            ->assertJsonPath('data.0.path', '/dashboard')->assertJsonPath('data.0.views', 2);
        $this->getJson('/api/v1/analytics/overview?period=7d')->assertOk()
            ->assertJsonPath('data.sessions', 1)->assertJsonPath('data.guest_sessions', 0);
        $this->travel(6)->minutes();
        $this->getJson('/api/v1/analytics/sessions?period=live')->assertJsonPath('meta.total', 0);
    }

    public function test_admin_traffic_includes_ip_and_only_queries_configured_cloud_hosts(): void
    {
        Http::preventStrayRequests();
        config(['analytics.umami_key' => null, 'analytics.region' => null, 'analytics.website' => 'test']);
        $id = (string) Str::uuid();
        AppPageView::create(['session_key' => $id, 'actor_kind' => 'guest', 'path' => '/login', 'ip' => '192.0.2.1', 'user_agent' => 'Demo Browser', 'created_at' => now()]);
        $path = '/api/v1/analytics/traffic?type=ip';
        $this->actingAs($this->userWithPermissions(['members.view']), 'sanctum')->getJson($path)->assertForbidden();
        $this->actingAs($this->adminUser(), 'sanctum');
        $this->getJson($path)->assertOk()->assertJsonPath('rows.0.label', '192.0.2.1')->assertJsonPath('stats.ips', 1);
        $this->getJson('/api/v1/analytics/sessions?search=192.0.2.1')->assertOk()->assertJsonPath('data.0.user_agent', 'Demo Browser');
        foreach (['path', 'entry', 'exit', 'hostname', 'referrer', 'browser', 'os', 'device', 'screen', 'viewport', 'language', 'timezone', 'actor_kind', 'standalone', 'touch', 'pixel_ratio'] as $type) {
            $this->getJson('/api/v1/analytics/traffic?type='.$type)->assertOk()->assertJsonPath('rows.0.count', 1);
        }
        $this->getJson('/api/v1/analytics/traffic?host=unknown')->assertUnprocessable();
        $this->getJson($path.'&host=melos.gr')->assertUnprocessable();
        $cloud = '/api/v1/analytics/traffic?type=country&host=melos.gr';
        $this->getJson($cloud)->assertOk()->assertJsonPath('state', 'missing');
        config(['analytics.umami_key' => 'fixture']);
        Http::fake([
            'https://api.umami.is/v1/websites/test/stats*' => Http::response(['visitors' => 5, 'pageviews' => 12, 'visits' => 7, 'bounces' => 2, 'totaltime' => 345]),
            'https://api.umami.is/v1/websites/test/metrics*' => Http::response([['x' => 'GR', 'y' => 4]]),
        ]);
        $this->getJson($cloud)->assertOk()->assertJsonPath('stats.pageviews', 12)->assertJsonPath('rows.0.label', 'GR')->assertJsonPath('rows.0.count', 4)->assertDontSee('fixture');
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer fixture') && $r['hostname'] === 'melos.gr' && ($r['type'] ?? null) === 'country');
    }

    public function test_activity_ties_late_pulses_to_the_correct_page(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        $id = (string) Str::uuid();
        $view = $this->postJson('/api/v1/analytics/page-views', ['session_key' => $id, 'path' => '/members'])->assertCreated()->json('data.view_id');
        $this->travel(20)->seconds();
        $this->postJson('/api/v1/analytics/page-views', ['session_key' => $id, 'path' => '/dashboard'])->assertCreated();
        $this->postJson('/api/v1/analytics/pulse', ['session_key' => $id, 'view_id' => $view, 'seconds' => 15])->assertOk();
        DB::table('analytics_events')->insert(['session_key' => $id, 'action' => 'login', 'status' => 200, 'created_at' => now()]);
        $this->getJson('/api/v1/analytics/activity')->assertUnauthorized();
        $this->actingAs($this->adminUser(), 'sanctum');
        $this->getJson('/api/v1/analytics/sessions/'.$id)->assertOk()->assertJsonPath('data.pages.0.active_seconds', 15)->assertJsonPath('data.pages.1.active_seconds', 0);
        $this->getJson('/api/v1/analytics/traffic?type=path')->assertOk()
            ->assertJsonPath('rows.0.label', '/dashboard')->assertJsonPath('rows.0.active', null)
            ->assertJsonPath('rows.1.visits', 1)->assertJsonPath('rows.1.active', 15)->assertJsonPath('rows.1.measured', 1);
        $this->getJson('/api/v1/analytics/activity')->assertOk()->assertJsonPath('total', 3);
        $this->getJson('/api/v1/analytics/activity?kind=events')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('rows.0.path', '/dashboard');
        $this->getJson('/api/v1/analytics/activity?kind=views&search=members')->assertJsonPath('total', 1);
    }

    public function test_admin_sees_estimated_area_for_existing_views(): void
    {
        $service = new IpArea;
        foreach (['127.0.0.1', '::1', '192.168.10.2', null] as $private) {
            $this->assertNull($service->lookup($private));
        }
        $this->mock(IpArea::class)->shouldReceive('lookup')->with('192.0.2.3')->andReturn('Alimos, Attica, GR');
        $id = (string) Str::uuid();
        AppPageView::create(['session_key' => $id, 'actor_kind' => 'guest', 'path' => '/login', 'ip' => '192.0.2.3', 'created_at' => now()]);
        $this->actingAs($this->adminUser(), 'sanctum');
        foreach (['sessions' => 'data.0', 'sessions/'.$id => 'data.session', 'activity' => 'rows.0', 'traffic?type=ip' => 'rows.0'] as $url => $path) {
            $this->getJson('/api/v1/analytics/'.$url)->assertOk()->assertJsonPath($path.'.area', 'Alimos, Attica, GR');
        }
    }

    public function test_analytics_sorting_applies_before_pagination(): void
    {
        $this->travelTo(now()->setTime(12, 0));
        $this->mock(IpArea::class)->shouldReceive('lookup')->andReturnUsing(fn ($ip) => $ip === '192.0.2.1' ? 'Athens' : 'London');
        for ($i = 31; $i >= 1; $i--) {
            $attributes = ['session_key' => (string) Str::uuid(), 'actor_kind' => 'guest', 'actor_name' => sprintf('User %02d', $i), 'path' => '/login', 'ip' => $i === 1 ? '192.0.2.1' : '192.0.2.2', 'created_at' => now()];
            AppPageView::create($attributes);
            if ($i === 31) {
                AppPageView::create($attributes);
            }
        }
        $this->actingAs($this->adminUser(), 'sanctum');
        $url = '/api/v1/analytics/';
        $this->getJson($url.'sessions?sort=name&dir=asc&per_page=10&page=2')->assertOk()->assertJsonPath('data.0.name', 'User 11');
        $this->getJson($url.'sessions?sort=views&dir=desc')->assertOk()->assertJsonPath('data.0.views', 2);
        $this->getJson($url.'activity?sort=visit&dir=desc')->assertOk()->assertJsonPath('rows.0.actor_name', 'User 31');
        $this->getJson($url.'activity?sort=area&dir=desc&page=2')->assertOk()->assertJsonPath('rows.1.area', 'Athens')->assertJsonPath('total', 32);
        $this->getJson($url.'activity?sort=area&dir=asc')->assertOk()->assertJsonPath('rows.0.area', 'Athens');
        $this->getJson($url.'sessions?dir=bad')->assertUnprocessable();
        $this->getJson($url.'activity?sort=bad')->assertUnprocessable();
    }
}
