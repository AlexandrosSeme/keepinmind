<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Domain\ValueObjects\Money;
use App\Modules\Finance\Models\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Repositories\Contracts\InvoiceRepositoryContract;
use App\Modules\Members\Models\Member;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\MembershipPlan;
use App\Modules\Payments\Models\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Settings\Services\SettingsService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Invoice lifecycle: issuance with VAT breakdown, settlement by payments,
 * refunds, voiding and overdue transitions. All arithmetic goes through the
 * Money value object.
 */
class InvoiceService
{
    public function __construct(
        private readonly InvoiceRepositoryContract $invoices,
        private readonly SettingsService $settings,
    ) {}

    /**
     * Issues the invoice that accompanies a membership purchase.
     */
    public function issueForMembership(Membership $membership, MembershipPlan $plan, int $issuedBy): Invoice
    {
        $gross = Money::fromCents($plan->price_cents);
        $breakdown = $gross->splitIncludingVat($plan->vat_rate);
        $dueInDays = $this->settings->getInt('finance.invoice_due_days');

        return DB::transaction(function () use ($membership, $plan, $issuedBy, $gross, $breakdown, $dueInDays): Invoice {
            $invoice = $this->invoices->create([
                'number' => $this->invoices->nextNumber(),
                'member_id' => $membership->member_id,
                'status' => InvoiceStatus::Issued->value,
                'issue_date' => $membership->starts_at->toDateString(),
                'due_date' => CarbonImmutable::parse($membership->starts_at->toDateString())
                    ->addDays($dueInDays)
                    ->toDateString(),
                'subtotal_cents' => $breakdown->net->cents,
                'vat_cents' => $breakdown->vat->cents,
                'total_cents' => $breakdown->gross->cents,
                'paid_cents' => 0,
                'notes' => sprintf('Membership: %s (%s – %s)', $plan->name, $membership->starts_at->toDateString(), $membership->ends_at->toDateString()),
                'created_by' => $issuedBy,
            ]);

            $invoice->items()->create([
                'description' => sprintf('%s — %d days', $plan->name, $plan->duration_days),
                'quantity' => 1,
                'unit_price_cents' => $gross->cents,
                'vat_rate' => $plan->vat_rate,
                'total_cents' => $gross->cents,
                'membership_id' => $membership->id,
            ]);

            return $invoice->refresh();
        });
    }

    /**
     * Applies a payment amount to the invoice and updates its status.
     */
    public function applyPayment(Invoice $invoice, int $amountCents): Invoice
    {
        if (! $invoice->status->isOpen()) {
            throw DomainRuleViolationException::because(sprintf('Invoice %s is not open for payment.', $invoice->number));
        }

        $paid = Money::fromCents($invoice->paid_cents)->add(Money::fromCents($amountCents));
        $status = $paid->cents >= $invoice->total_cents
            ? InvoiceStatus::Paid
            : InvoiceStatus::PartiallyPaid;

        return $this->invoices->update($invoice, [
            'paid_cents' => $paid->cents,
            'status' => $status->value,
        ]);
    }

    /**
     * Reverses a refund amount on the invoice.
     */
    public function reversePayment(Invoice $invoice, int $amountCents): Invoice
    {
        $paidCents = max(0, $invoice->paid_cents - $amountCents);
        $status = match (true) {
            $paidCents >= $invoice->total_cents => InvoiceStatus::Paid,
            $paidCents > 0 => InvoiceStatus::PartiallyPaid,
            $invoice->due_date->isPast() => InvoiceStatus::Overdue,
            default => InvoiceStatus::Issued,
        };

        return $this->invoices->update($invoice, [
            'paid_cents' => $paidCents,
            'status' => $status->value,
        ]);
    }

    /**
     * @throws DomainRuleViolationException
     */
    public function void(Invoice $invoice): Invoice
    {
        if ($invoice->paid_cents > 0) {
            throw DomainRuleViolationException::because('Invoices with recorded payments cannot be voided — refund the payments first.');
        }

        return $this->invoices->update($invoice, ['status' => InvoiceStatus::Void->value]);
    }

    /**
     * Drops an open balance from the debts list. Payments already recorded
     * stay on the member.
     */
    public function discard(Invoice $invoice): Invoice
    {
        if ($invoice->status === InvoiceStatus::Void) {
            return $invoice;
        }

        return $this->invoices->update($invoice, ['status' => InvoiceStatus::Void->value]);
    }

    /**
     * Opens a balance the member still has to pay, with the date it is due.
     * The amount is the gross they will pay. No VAT is added on top.
     */
    public function issueBalance(int $memberId, CarbonImmutable $dueDate, int $totalCents, int $issuedBy): Invoice
    {
        if (Member::query()->find($memberId) === null) {
            throw DomainRuleViolationException::because('Member not found.');
        }

        if ($totalCents <= 0) {
            throw DomainRuleViolationException::because('The amount due must be greater than zero.');
        }

        return DB::transaction(function () use ($memberId, $dueDate, $totalCents, $issuedBy): Invoice {
            $invoice = $this->invoices->create([
                'number' => $this->invoices->nextNumber(),
                'member_id' => $memberId,
                'status' => $dueDate->isPast() ? InvoiceStatus::Overdue->value : InvoiceStatus::Issued->value,
                'issue_date' => today()->toDateString(),
                'due_date' => $dueDate->toDateString(),
                'subtotal_cents' => $totalCents,
                'vat_cents' => 0,
                'total_cents' => $totalCents,
                'paid_cents' => 0,
                'notes' => 'Balance recorded from the member page.',
                'created_by' => $issuedBy,
            ]);

            $invoice->items()->create([
                'description' => 'Open balance',
                'quantity' => 1,
                'unit_price_cents' => $totalCents,
                'vat_rate' => 0,
                'total_cents' => $totalCents,
            ]);

            return $invoice->refresh()->load(['member.user', 'items']);
        });
    }

    /**
     * Changes when an open balance is due and how much is still to be paid.
     */
    public function reschedule(Invoice $invoice, CarbonImmutable $dueDate, int $balanceCents): Invoice
    {
        if (! $invoice->status->isOpen()) {
            throw DomainRuleViolationException::because('Only an open balance can be changed.');
        }

        if ($balanceCents < 0) {
            throw DomainRuleViolationException::because('The amount due cannot be negative.');
        }

        $totalCents = $invoice->paid_cents + $balanceCents;
        $amountChanged = $totalCents !== $invoice->total_cents;
        $status = match (true) {
            $balanceCents === 0 => InvoiceStatus::Paid,
            $invoice->paid_cents > 0 => InvoiceStatus::PartiallyPaid,
            $dueDate->isPast() => InvoiceStatus::Overdue,
            default => InvoiceStatus::Issued,
        };

        return DB::transaction(function () use ($invoice, $dueDate, $totalCents, $amountChanged, $status): Invoice {
            $attributes = [
                'due_date' => $dueDate->toDateString(),
                'status' => $status->value,
            ];

            if ($amountChanged) {
                $vatCents = $invoice->total_cents > 0
                    ? (int) round($invoice->vat_cents * $totalCents / $invoice->total_cents)
                    : 0;
                $attributes['total_cents'] = $totalCents;
                $attributes['vat_cents'] = $vatCents;
                $attributes['subtotal_cents'] = $totalCents - $vatCents;
            }

            $updated = $this->invoices->update($invoice, $attributes);

            if ($amountChanged && $updated->items()->count() === 1) {
                $updated->items()->first()?->update([
                    'unit_price_cents' => $totalCents,
                    'total_cents' => $totalCents,
                ]);
            }

            return $updated->refresh()->load(['member.user', 'items']);
        });
    }

    /**
     * Sets the invoice paid balance from its completed charges and refunds.
     */
    public function syncPaidFromPayments(Invoice $invoice): Invoice
    {
        $row = Payment::query()
            ->where('invoice_id', $invoice->id)
            ->where('status', PaymentStatus::Completed->value)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'refund' THEN -amount_cents ELSE amount_cents END), 0) as net")
            ->first();
        $net = (int) ($row->net ?? 0);

        if ($net < 0) {
            throw DomainRuleViolationException::because('The payments on this invoice would leave a negative balance.');
        }

        if ($net > $invoice->total_cents) {
            throw DomainRuleViolationException::because(sprintf(
                'The amount exceeds the open balance of invoice %s (€%s). Raise the amount due first.',
                $invoice->number,
                number_format($invoice->balanceCents() / 100, 2),
            ));
        }

        $status = match (true) {
            $invoice->total_cents > 0 && $net >= $invoice->total_cents => InvoiceStatus::Paid,
            $net > 0 => InvoiceStatus::PartiallyPaid,
            $invoice->due_date->isPast() => InvoiceStatus::Overdue,
            default => InvoiceStatus::Issued,
        };

        return $this->invoices->update($invoice, [
            'paid_cents' => $net,
            'status' => $status->value,
        ]);
    }

    /**
     * @return array<int, Invoice>
     */
    public function markOverdue(): array
    {
        return $this->invoices->markOverdue();
    }
}
