<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Domain\ValueObjects\Money;
use App\Modules\Finance\Models\Enums\InvoiceStatus;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Repositories\Contracts\InvoiceRepositoryContract;
use App\Modules\Memberships\Models\Membership;
use App\Modules\Memberships\Models\MembershipPlan;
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
     * @return array<int, Invoice>
     */
    public function markOverdue(): array
    {
        return $this->invoices->markOverdue();
    }
}
