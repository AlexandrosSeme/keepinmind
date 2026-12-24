<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Finance\Models\Invoice;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\MembershipPlan;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class PaymentsTest extends TestCase
{
    use RefreshDatabase;

    private Member $member;

    private int $invoiceId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->member = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0001',
            'first_name' => 'Νίκος',
            'last_name' => 'Δοκιμή',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);

        $plan = MembershipPlan::query()->create([
            'name' => 'Monthly',
            'slug' => 'monthly',
            'duration_days' => 30,
            'price_cents' => 4500,
            'vat_rate' => 24.0,
            'is_active' => true,
        ]);

        $membership = $this->member->memberships()->create([
            'plan_id' => $plan->id,
            'status' => 'active',
            'starts_at' => today()->toDateString(),
            'ends_at' => today()->addDays(29)->toDateString(),
            'price_cents' => 4500,
            'vat_rate' => 24.0,
        ]);

        $invoice = Invoice::query()->create([
            'number' => 'INV-2026-0001',
            'member_id' => $this->member->id,
            'status' => 'issued',
            'issue_date' => today()->toDateString(),
            'due_date' => today()->addDays(14)->toDateString(),
            'subtotal_cents' => 3629,
            'vat_cents' => 871,
            'total_cents' => 4500,
            'paid_cents' => 0,
        ]);

        $invoice->items()->create([
            'description' => 'Monthly — 30 days',
            'quantity' => 1,
            'unit_price_cents' => 4500,
            'vat_rate' => 24.0,
            'total_cents' => 4500,
            'membership_id' => $membership->id,
        ]);

        $this->invoiceId = $invoice->id;
    }

    #[Test]
    public function a_full_payment_settles_the_invoice(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/payments', [
                'member_id' => $this->member->id,
                'amount' => 45.00,
                'method' => 'card',
                'invoice_id' => $this->invoiceId,
            ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'charge')
            ->assertJsonPath('data.amount', 45);

        $this->assertDatabaseHas('invoices', ['id' => $this->invoiceId, 'status' => 'paid', 'paid_cents' => 4500]);
    }

    #[Test]
    public function a_partial_payment_marks_the_invoice_partially_paid(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/payments', [
                'member_id' => $this->member->id,
                'amount' => 20.00,
                'method' => 'cash',
                'invoice_id' => $this->invoiceId,
            ])
            ->assertCreated();

        $this->assertDatabaseHas('invoices', ['id' => $this->invoiceId, 'status' => 'partially_paid', 'paid_cents' => 2000]);
    }

    #[Test]
    public function overpaying_an_invoice_is_rejected(): void
    {
        $this->actingAs($this->adminUser(), 'sanctum')
            ->postJson('/api/v1/payments', [
                'member_id' => $this->member->id,
                'amount' => 100.00,
                'method' => 'cash',
                'invoice_id' => $this->invoiceId,
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'domain_rule_violation');
    }

    #[Test]
    public function refunds_reverses_the_invoice_settlement(): void
    {
        $admin = $this->adminUser();

        $paymentId = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/payments', [
                'member_id' => $this->member->id,
                'amount' => 45.00,
                'method' => 'card',
                'invoice_id' => $this->invoiceId,
            ])
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/payments/{$paymentId}/refund", ['amount' => 15.00, 'reason' => 'goodwill'])
            ->assertCreated()
            ->assertJsonPath('data.type', 'refund')
            ->assertJsonPath('data.amount', 15);

        $this->assertDatabaseHas('invoices', ['id' => $this->invoiceId, 'status' => 'partially_paid', 'paid_cents' => 3000]);

        // Refunding more than the remaining refundable balance is rejected.
        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/v1/payments/{$paymentId}/refund", ['amount' => 40.00])
            ->assertStatus(422);
    }

    #[Test]
    public function payments_are_filterable_by_method_and_date(): void
    {
        $admin = $this->adminUser();

        Payment::query()->create([
            'uuid' => fake()->uuid(),
            'member_id' => $this->member->id,
            'type' => 'charge',
            'amount_cents' => 500,
            'method' => 'cash',
            'paid_at' => today()->toDateString().' 10:00:00',
            'received_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin, 'sanctum')
            ->getJson('/api/v1/payments?method=cash&from='.today()->toDateString().'&to='.today()->toDateString())
            ->assertOk();

        $this->assertSame(1, $response->json('meta.total'));
        $this->assertSame('cash', $response->json('data.0.method'));
    }

    #[Test]
    public function the_debts_view_lists_open_invoices_with_balances(): void
    {
        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/finance/debts')
            ->assertOk()
            ->assertJsonStructure(['data' => ['summary' => ['count', 'open_cents', 'overdue_cents', 'members'], 'invoices']]);

        $this->assertSame(1, $response->json('data.summary.count'));
        $this->assertSame(4500, $response->json('data.summary.open_cents'));
        $this->assertSame(4500, $response->json('data.invoices.0.balance_cents'));
    }

    #[Test]
    public function the_debts_view_can_list_one_members_open_invoices(): void
    {
        $other = Member::query()->create([
            'uuid' => fake()->uuid(),
            'code' => 'M-0002',
            'first_name' => 'Άλλος',
            'last_name' => 'Οφειλέτης',
            'status' => 'active',
            'joined_at' => today()->toDateString(),
        ]);

        Invoice::query()->create([
            'number' => 'INV-2026-0002',
            'member_id' => $other->id,
            'status' => 'issued',
            'issue_date' => today()->toDateString(),
            'due_date' => today()->addDays(7)->toDateString(),
            'subtotal_cents' => 2000,
            'vat_cents' => 0,
            'total_cents' => 2000,
            'paid_cents' => 0,
        ]);

        $response = $this->actingAs($this->adminUser(), 'sanctum')
            ->getJson('/api/v1/finance/debts?member_id='.$this->member->id)
            ->assertOk();

        $this->assertCount(1, $response->json('data.invoices'));
        $this->assertSame($this->member->id, $response->json('data.invoices.0.member_id'));
    }

    #[Test]
    public function a_charge_date_and_amount_can_be_corrected(): void
    {
        $admin = $this->adminUser();

        $payment = Payment::query()->create([
            'uuid' => fake()->uuid(),
            'member_id' => $this->member->id,
            'invoice_id' => $this->invoiceId,
            'type' => 'charge',
            'status' => 'completed',
            'amount_cents' => 2000,
            'method' => 'cash',
            'paid_at' => today()->toDateString().' 10:00:00',
            'received_by' => $admin->id,
        ]);
        Invoice::query()->whereKey($this->invoiceId)->update([
            'paid_cents' => 2000,
            'status' => 'partially_paid',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/payments/{$payment->id}", [
                'amount' => 30,
                'paid_at' => '2026-01-15',
                'method' => 'card',
            ])
            ->assertOk()
            ->assertJsonPath('data.amount', 30);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'amount_cents' => 3000,
            'method' => 'card',
        ]);
        $this->assertDatabaseHas('invoices', [
            'id' => $this->invoiceId,
            'paid_cents' => 3000,
            'status' => 'partially_paid',
        ]);
    }

    #[Test]
    public function an_open_balance_can_be_given_a_due_date_and_amount(): void
    {
        $admin = $this->adminUser();

        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/v1/invoices/{$this->invoiceId}", [
                'due_date' => '2027-02-01',
                'balance' => 20,
            ])
            ->assertOk()
            ->assertJsonPath('data.balance', 20)
            ->assertJsonPath('data.due_date', '2027-02-01');

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/v1/invoices', [
                'member_id' => $this->member->id,
                'due_date' => '2027-03-01',
                'amount' => 15,
            ])
            ->assertCreated()
            ->assertJsonPath('data.balance', 15);

        $this->assertSame('2027-03-01', $created->json('data.due_date'));
    }

    #[Test]
    public function a_payment_and_an_open_balance_can_be_removed(): void
    {
        $admin = $this->adminUser();

        $payment = Payment::query()->create([
            'uuid' => fake()->uuid(),
            'member_id' => $this->member->id,
            'invoice_id' => $this->invoiceId,
            'type' => 'charge',
            'status' => 'completed',
            'amount_cents' => 2000,
            'method' => 'cash',
            'paid_at' => today()->toDateString().' 10:00:00',
            'received_by' => $admin->id,
        ]);
        Invoice::query()->whereKey($this->invoiceId)->update([
            'paid_cents' => 2000,
            'status' => 'partially_paid',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/payments/{$payment->id}")
            ->assertNoContent();

        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
        $this->assertDatabaseHas('invoices', [
            'id' => $this->invoiceId,
            'paid_cents' => 0,
            'status' => 'issued',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/v1/invoices/{$this->invoiceId}")
            ->assertNoContent();

        $this->assertDatabaseHas('invoices', [
            'id' => $this->invoiceId,
            'status' => 'void',
        ]);
    }
}
