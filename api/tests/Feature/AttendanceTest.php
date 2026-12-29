<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Attendance\Models\EntranceLog;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class AttendanceTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0001',
            'first_name' => 'Ελένη',
            'last_name' => 'Δοκιμή',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);
    }

    private function grantActiveMembership(): int
    {
        $plan = MembershipPlan::query()->create([
            'name' => 'Monthly',
            'slug' => 'monthly',
            'duration_days' => 30,
            'price_cents' => 4500,
            'vat_rate' => 24.0,
            'is_active' => true,
        ]);

        return $this->member->memberships()->create([
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addDays(29)->toDateString(),
            'price_cents' => 4500,
            'vat_rate' => 24.0,
        ])->id;
    }

    #[Test]
    public function a_member_with_an_active_membership_can_check_in(): void
    {
        $membershipId = $this->grantActiveMembership();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', [
                'code' => $this->member->code,
                'method' => 'manual',
            ])
            ->assertCreated()
            ->assertJsonPath('data.member.name', 'Ελένη Δοκιμή')
            ->assertJsonPath('data.is_open', true);

        $this->assertDatabaseHas('visits', [
            'member_id' => $this->member->id,
            'membership_id' => $membershipId,
            'checked_out_at' => null,
        ]);
    }

    #[Test]
    public function check_in_requires_a_valid_membership(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', [
                'code' => $this->member->code,
                'method' => 'manual',
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');
    }

    #[Test]
    public function a_repeated_rejection_within_two_minutes_is_logged_once(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', [
                'code' => $this->member->code,
                'method' => 'manual',
            ])
            ->assertStatus(422);

        $this->travel(1)->seconds();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', [
                'code' => $this->member->code,
                'method' => 'manual',
            ])
            ->assertStatus(422);

        $this->assertSame(1, EntranceLog::query()->where('member_id', $this->member->id)->count());

        $this->travel(121)->seconds();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', [
                'code' => $this->member->code,
                'method' => 'manual',
            ])
            ->assertStatus(422);

        $this->assertSame(2, EntranceLog::query()->where('member_id', $this->member->id)->count());
    }

    #[Test]
    public function a_repeated_unreadable_door_scan_is_logged_once(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', [
                'code' => 'M-0001',
                'method' => 'qr',
            ])
            ->assertStatus(422);

        $this->travel(1)->seconds();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', [
                'code' => 'M-0001',
                'method' => 'qr',
            ])
            ->assertStatus(422);

        $this->assertSame(1, EntranceLog::query()->whereNull('member_id')->count());
    }

    #[Test]
    public function a_frozen_membership_blocks_entry(): void
    {
        $plan = MembershipPlan::query()->create([
            'name' => 'Monthly', 'slug' => 'monthly', 'duration_days' => 30,
            'price_cents' => 4500, 'vat_rate' => 24.0, 'is_active' => true,
        ]);

        $this->member->memberships()->create([
            'plan_id' => $plan->id,
            'status' => 'frozen',
            'starts_at' => today()->subDays(5)->toDateString(),
            'ends_at' => today()->addDays(25)->toDateString(),
            'price_cents' => 4500,
            'vat_rate' => 24.0,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', [
                'code' => $this->member->code,
                'method' => 'manual',
            ])
            ->assertStatus(422);
    }

    #[Test]
    public function the_grace_period_still_admits_recently_expired_memberships(): void
    {
        $plan = MembershipPlan::query()->create([
            'name' => 'Monthly', 'slug' => 'monthly', 'duration_days' => 30,
            'price_cents' => 4500, 'vat_rate' => 24.0, 'is_active' => true,
        ]);

        $this->member->memberships()->create([
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => today()->subDays(31)->toDateString(),
            'ends_at' => today()->subDays(2)->toDateString(), // expired 2 days ago, within the 3-day grace
            'price_cents' => 4500,
            'vat_rate' => 24.0,
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', [
                'code' => $this->member->code,
                'method' => 'manual',
            ])
            ->assertCreated();
    }

    #[Test]
    public function a_repeat_scan_while_the_member_is_still_inside_is_ignored(): void
    {
        $this->grantActiveMembership();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => 'M-0001', 'method' => 'manual'])
            ->assertCreated()
            ->assertJsonPath('data.repeated', false);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => 'M-0001', 'method' => 'manual'])
            ->assertCreated()
            ->assertJsonPath('data.repeated', true);

        $this->travel(10)->seconds();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => 'M-0001', 'method' => 'manual'])
            ->assertCreated()
            ->assertJsonPath('data.repeated', true);

        $this->assertSame(1, $this->member->visits()->count());
        $this->assertSame(1, EntranceLog::query()->where('member_id', $this->member->id)->count());
        $this->assertDatabaseMissing('entrance_logs', [
            'member_id' => $this->member->id,
            'validation_status' => 'invalid',
        ]);
    }

    #[Test]
    public function a_member_can_check_in_again_after_the_presence_window(): void
    {
        $this->grantActiveMembership();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => 'M-0001', 'method' => 'manual'])
            ->assertCreated();

        $this->travel(30)->minutes();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => 'M-0001', 'method' => 'manual'])
            ->assertCreated()
            ->assertJsonPath('data.repeated', true);

        $this->assertSame(1, $this->member->visits()->count());
        $this->assertSame(1, EntranceLog::query()->where('member_id', $this->member->id)->count());

        $this->travel(61)->minutes();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => 'M-0001', 'method' => 'manual'])
            ->assertCreated()
            ->assertJsonPath('data.repeated', false);

        $this->assertSame(2, $this->member->visits()->count());
        $this->assertSame(1, $this->member->visits()->whereNull('checked_out_at')->count());
        $this->assertSame(2, EntranceLog::query()->where('member_id', $this->member->id)->count());
        $this->assertDatabaseMissing('entrance_logs', [
            'member_id' => $this->member->id,
            'validation_status' => 'invalid',
        ]);
    }

    #[Test]
    public function check_out_closes_the_visit(): void
    {
        $this->grantActiveMembership();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => 'M-0001', 'method' => 'manual'])
            ->assertCreated();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-out', ['member_id' => $this->member->id])
            ->assertOk()
            ->assertJsonPath('data.is_open', false);

        // After checking out, the member can check in again.
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/attendance/check-in', ['code' => 'M-0001', 'method' => 'manual'])
            ->assertCreated();
    }
}
