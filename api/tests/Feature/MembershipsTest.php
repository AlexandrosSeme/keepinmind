<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Finance\Models\Invoice;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\MembershipPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class MembershipsTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private MembershipPlan $plan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0001',
            'first_name' => 'Μαρία',
            'last_name' => 'Δοκιμή',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);

        $this->plan = MembershipPlan::query()->create([
            'name' => 'Monthly Unlimited',
            'slug' => 'monthly-unlimited',
            'duration_days' => 30,
            'price_cents' => 4500,
            'vat_rate' => 24.0,
            'freeze_days_allowed' => 7,
            'is_active' => true,
        ]);
    }

    #[Test]
    public function purchasing_a_membership_issues_an_invoice_with_the_vat_breakdown(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/memberships', ['member_id' => $this->member->id, 'plan_id' => $this->plan->id])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.starts_at', today()->toDateString())
            ->assertJsonPath('data.ends_at', today()->addDays(29)->toDateString());

        $invoice = Invoice::query()->firstOrFail();

        $this->assertSame(4500, $invoice->total_cents);
        $this->assertSame(3629, $invoice->subtotal_cents);
        $this->assertSame(871, $invoice->vat_cents);
        $this->assertSame('issued', $invoice->status->value);
    }

    #[Test]
    public function renewals_start_the_day_after_the_current_membership_ends(): void
    {
        $admin = $this->adminUser();

        $first = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', ['member_id' => $this->member->id, 'plan_id' => $this->plan->id])
            ->json('data.id');

        $renewal = $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/memberships/{$first}/renew", [])
            ->assertCreated()
            ->json('data');

        $this->assertSame(
            today()->addDays(30)->toDateString(),
            $renewal['starts_at'],
        );
        $this->assertSame(
            today()->addDays(30 + 29)->toDateString(),
            $renewal['ends_at'],
        );
    }

    #[Test]
    public function a_second_purchase_without_a_start_date_becomes_a_renewal(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', ['member_id' => $this->member->id, 'plan_id' => $this->plan->id])
            ->assertCreated();

        // No explicit start date: the renewal starts right after the current term.
        $renewal = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', ['member_id' => $this->member->id, 'plan_id' => $this->plan->id])
            ->assertCreated()
            ->json('data');

        $this->assertSame(today()->addDays(30)->toDateString(), $renewal['starts_at']);
        $this->assertSame('pending', $renewal['status']);
    }

    #[Test]
    public function an_explicit_start_date_overlapping_the_current_term_is_rejected(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', ['member_id' => $this->member->id, 'plan_id' => $this->plan->id])
            ->assertCreated();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->member->id,
                'plan_id' => $this->plan->id,
                'starts_at' => today()->addDays(5)->toDateString(), // inside the current term
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');
    }

    #[Test]
    public function freezing_extends_the_end_date_when_unfrozen(): void
    {
        $admin = $this->adminUser();

        $id = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', ['member_id' => $this->member->id, 'plan_id' => $this->plan->id])
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/memberships/{$id}/freeze")
            ->assertOk()
            ->assertJsonPath('data.status', 'frozen');

        $expectedEndsAt = today()->addDays(29 + 5)->toDateString(); // captured before time travel
        $this->travel(5)->days();

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/memberships/{$id}/unfreeze")
            ->assertOk()
            ->assertJsonPath('data.status', 'active');

        $membership = Membership::query()->findOrFail($id);

        $this->assertSame(5, $membership->freeze_days_used);
        $this->assertSame($expectedEndsAt, $membership->ends_at->toDateString());
    }

    #[Test]
    public function freeze_allowance_is_enforced(): void
    {
        $admin = $this->adminUser();

        $id = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', ['member_id' => $this->member->id, 'plan_id' => $this->plan->id])
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/memberships/{$id}/freeze")
            ->assertOk();

        $this->travel(8)->days(); // exceeds the 7 allowed freeze days

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/memberships/{$id}/unfreeze")
            ->assertOk();

        $membership = Membership::query()->findOrFail($id);

        $this->assertSame(7, $membership->freeze_days_used); // capped at the allowance
    }

    #[Test]
    public function cancelling_a_live_membership_works_but_only_once(): void
    {
        $admin = $this->adminUser();

        $id = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', ['member_id' => $this->member->id, 'plan_id' => $this->plan->id])
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/memberships/{$id}/cancel", ['reason' => 'moving away'])
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/memberships/{$id}/cancel")
            ->assertStatus(422);
    }

    #[Test]
    public function inactive_plans_cannot_be_sold(): void
    {
        $this->plan->update(['is_active' => false]);

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/memberships', ['member_id' => $this->member->id, 'plan_id' => $this->plan->id])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');
    }

    #[Test]
    public function a_sixty_day_plan_starts_on_the_chosen_day_and_lasts_sixty_days(): void
    {
        $plan = MembershipPlan::query()->create([
            'name' => '2-Month Unlimited',
            'slug' => 'two-month-unlimited',
            'duration_days' => 60,
            'price_cents' => 8500,
            'vat_rate' => 24.0,
            'is_active' => true,
        ]);
        $startsAt = today()->addDay()->toDateString();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->member->id,
                'plan_id' => $plan->id,
                'starts_at' => $startsAt,
            ])
            ->assertCreated()
            ->assertJsonPath('data.starts_at', $startsAt)
            ->assertJsonPath('data.ends_at', today()->addDay()->addDays(59)->toDateString());
    }

    #[Test]
    public function a_package_can_start_in_the_past_and_stay_active_until_its_end(): void
    {
        $startsAt = today()->subDays(10)->toDateString();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->member->id,
                'plan_id' => $this->plan->id,
                'starts_at' => $startsAt,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.starts_at', $startsAt)
            ->assertJsonPath('data.ends_at', today()->subDays(10)->addDays(29)->toDateString());
    }

    #[Test]
    public function a_fully_past_package_is_stored_as_expired(): void
    {
        $startsAt = today()->subDays(40)->toDateString();
        $endsAt = today()->subDays(11)->toDateString();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->member->id,
                'plan_id' => $this->plan->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'expired')
            ->assertJsonPath('data.starts_at', $startsAt)
            ->assertJsonPath('data.ends_at', $endsAt);
    }

    #[Test]
    public function a_custom_end_date_is_kept_on_purchase(): void
    {
        $endsAt = today()->addDays(10)->toDateString();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->member->id,
                'plan_id' => $this->plan->id,
                'starts_at' => today()->toDateString(),
                'ends_at' => $endsAt,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.ends_at', $endsAt);
    }

    #[Test]
    public function an_expired_membership_can_have_its_end_date_corrected(): void
    {
        $admin = $this->adminUser();
        $startsAt = today()->subDays(40)->toDateString();
        $endsAt = today()->subDays(11)->toDateString();

        $id = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->member->id,
                'plan_id' => $this->plan->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ])
            ->json('data.id');

        $correctedEnd = today()->addDays(5)->toDateString();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/memberships/{$id}/adjust", ['ends_at' => $correctedEnd])
            ->assertOk()
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.ends_at', $correctedEnd);
    }

    #[Test]
    public function a_past_start_overlapping_the_current_term_is_still_rejected(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', ['member_id' => $this->member->id, 'plan_id' => $this->plan->id])
            ->assertCreated();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->member->id,
                'plan_id' => $this->plan->id,
                'starts_at' => today()->subDays(3)->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');
    }

    #[Test]
    public function recording_a_past_package_shows_on_the_member_even_if_an_older_one_ends_later(): void
    {
        $admin = $this->adminUser();

        $this->member->memberships()->create([
            'plan_id' => $this->plan->id,
            'status' => 'expired',
            'starts_at' => today()->subDays(5)->toDateString(),
            'ends_at' => today()->subDays(2)->toDateString(),
            'price_cents' => 4500,
            'vat_rate' => 24.0,
        ]);

        $startsAt = today()->subDays(40)->toDateString();
        $endsAt = today()->subDays(11)->toDateString();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->member->id,
                'plan_id' => $this->plan->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'expired');

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/v1/members/{$this->member->id}")
            ->assertOk()
            ->assertJsonPath('data.subscription_status', 'expired')
            ->assertJsonPath('data.current_membership.starts_at', $startsAt)
            ->assertJsonPath('data.current_membership.ends_at', $endsAt);
    }

    #[Test]
    public function custom_dates_can_be_saved_without_a_package(): void
    {
        $startsAt = today()->subDays(3)->toDateString();
        $endsAt = today()->addDays(40)->toDateString();

        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->member->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
            ])
            ->assertCreated()
            ->assertJsonPath('data.plan_id', null)
            ->assertJsonPath('data.plan', null)
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.starts_at', $startsAt)
            ->assertJsonPath('data.ends_at', $endsAt);

        $this->assertSame(0, Invoice::query()->count());

        $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson("/api/v1/members/{$this->member->id}")
            ->assertOk()
            ->assertJsonPath('data.subscription_status', 'active')
            ->assertJsonPath('data.current_membership.starts_at', $startsAt)
            ->assertJsonPath('data.current_membership.ends_at', $endsAt)
            ->assertJsonPath('data.current_membership.plan_id', null);
    }

    #[Test]
    public function custom_dates_without_a_package_need_both_ends(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/memberships', [
                'member_id' => $this->member->id,
                'starts_at' => today()->toDateString(),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['ends_at']);
    }

    #[Test]
    public function deleting_a_plan_deactivates_it(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->deleteJson("/api/v1/membership-plans/{$this->plan->id}")
            ->assertNoContent();

        $this->assertFalse($this->plan->fresh()->is_active);
    }
}
