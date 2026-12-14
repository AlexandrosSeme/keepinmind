<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Classes\Models\ClassBooking;
use App\Modules\Classes\Models\ClassSession;
use App\Modules\Classes\Models\ClassType;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\MembershipPlan;
use App\Modules\Staff\Models\Enums\StaffPosition;
use App\Modules\Staff\Models\StaffMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class ClassesTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private ClassSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0001',
            'first_name' => 'Κατερίνα',
            'last_name' => 'Δοκιμή',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);

        $plan = MembershipPlan::query()->create([
            'name' => 'Monthly', 'slug' => 'monthly', 'duration_days' => 30,
            'price_cents' => 4500, 'vat_rate' => 24.0, 'is_active' => true,
        ]);

        $this->member->memberships()->create([
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addDays(29)->toDateString(),
            'price_cents' => 4500,
            'vat_rate' => 24.0,
        ]);

        $type = ClassType::query()->create([
            'name' => 'Yoga', 'slug' => 'yoga', 'color' => '#38bdf8',
            'default_duration_minutes' => 60, 'capacity' => 2, 'is_active' => true,
        ]);

        $trainer = StaffMember::query()->create([
            'first_name' => 'Trainer', 'last_name' => 'Test', 'position' => StaffPosition::Trainer->value, 'is_active' => true,
        ]);

        $this->session = ClassSession::query()->create([
            'class_type_id' => $type->id,
            'trainer_id' => $trainer->id,
            'starts_at' => now()->addDays(2)->setTime(18, 0),
            'ends_at' => now()->addDays(2)->setTime(19, 0),
            'capacity' => 2,
            'status' => 'scheduled',
            'room' => 'Studio 1',
        ]);
    }

    #[Test]
    public function a_member_with_a_membership_can_book_a_session(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/v1/class-sessions/{$this->session->id}/bookings", ['member_id' => $this->member->id])
            ->assertCreated()
            ->assertJsonPath('data.status', 'booked')
            ->assertJsonPath('data.member.name', 'Κατερίνα Δοκιμή');

        $this->assertDatabaseHas('class_bookings', [
            'class_session_id' => $this->session->id,
            'member_id' => $this->member->id,
            'status' => 'booked',
        ]);
    }

    #[Test]
    public function double_booking_is_rejected(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/class-sessions/{$this->session->id}/bookings", ['member_id' => $this->member->id])
            ->assertCreated();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/class-sessions/{$this->session->id}/bookings", ['member_id' => $this->member->id])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');
    }

    #[Test]
    public function capacity_is_enforced(): void
    {
        $admin = $this->adminUser();

        foreach (['A', 'B'] as $i => $name) {
            $other = Member::query()->create([
                'uuid' => fake()->uuid(),
                'code' => sprintf('M-%04d', $i + 2),
                'first_name' => $name,
                'last_name' => 'Φίλος',
                'status' => 'active',
                'joined_at' => today()->toDateString(),
            ]);

            $this->member->memberships()->first()->replicate()->fill(['member_id' => $other->id])->save();

            $this->actingAs($admin, 'sanctum')
                ->postJson("/api/v1/class-sessions/{$this->session->id}/bookings", ['member_id' => $other->id])
                ->assertCreated();
        }

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/class-sessions/{$this->session->id}/bookings", ['member_id' => $this->member->id])
            ->assertStatus(422);
    }

    #[Test]
    public function cancelling_inside_the_cutoff_window_is_rejected(): void
    {
        $this->session->update(['starts_at' => now()->addHour()]); // cutoff is 2h

        $bookingId = ClassBooking::query()->create([
            'class_session_id' => $this->session->id,
            'member_id' => $this->member->id,
            'status' => 'booked',
            'booked_at' => now(),
        ])->id;

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/v1/class-bookings/{$bookingId}/cancel")
            ->assertStatus(422);
    }

    #[Test]
    public function cancelling_a_booking_before_the_cutoff_works(): void
    {
        $bookingId = ClassBooking::query()->create([
            'class_session_id' => $this->session->id, // starts in 2 days
            'member_id' => $this->member->id,
            'status' => 'booked',
            'booked_at' => now(),
        ])->id;

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/v1/class-bookings/{$bookingId}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    #[Test]
    public function cancelling_a_session_cancels_its_bookings(): void
    {
        ClassBooking::query()->create([
            'class_session_id' => $this->session->id,
            'member_id' => $this->member->id,
            'status' => 'booked',
            'booked_at' => now(),
        ]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson("/api/v1/class-sessions/{$this->session->id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertDatabaseHas('class_bookings', [
            'class_session_id' => $this->session->id,
            'status' => 'cancelled',
        ]);
    }
}
