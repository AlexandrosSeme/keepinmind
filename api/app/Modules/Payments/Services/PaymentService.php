<?php

declare(strict_types=1);

namespace App\Modules\Payments\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Core\Domain\ValueObjects\Money;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Repositories\Contracts\InvoiceRepositoryContract;
use App\Modules\Finance\Services\InvoiceService;
use App\Modules\Members\Repositories\Contracts\MemberRepositoryContract;
use App\Modules\Payments\DTOs\PaymentData;
use App\Modules\Payments\Events\PaymentRecorded;
use App\Modules\Payments\Events\PaymentRefunded;
use App\Modules\Payments\Models\Enums\PaymentMethod;
use App\Modules\Payments\Models\Enums\PaymentType;
use App\Modules\Payments\Models\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Repositories\Contracts\PaymentRepositoryContract;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Records charges and refunds, settling the linked invoice inside the same
 * transaction. All amounts are integer cents via the Money value object.
 */
class PaymentService
{
    public function __construct(
        private readonly PaymentRepositoryContract $payments,
        private readonly MemberRepositoryContract $members,
        private readonly InvoiceRepositoryContract $invoices,
        private readonly InvoiceService $invoiceService,
    ) {}

    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return $this->payments->paginate($params);
    }

    public function findById(int $id): Payment
    {
        $payment = $this->payments->findById($id);

        if ($payment === null) {
            throw DomainRuleViolationException::because('Payment not found.');
        }

        return $payment;
    }

    public function record(PaymentData $data, int $receivedBy): Payment
    {
        $member = $this->members->findById($data->memberId);

        if ($member === null) {
            throw DomainRuleViolationException::because('Member not found.');
        }

        $amount = Money::fromCents($data->amountCents);

        if ($amount->isZero()) {
            throw DomainRuleViolationException::because('The payment amount must be greater than zero.');
        }

        $invoice = $this->resolveInvoice($data->invoiceId, $member->id);

        if ($invoice !== null && $amount->cents > $invoice->balanceCents()) {
            throw DomainRuleViolationException::because(sprintf(
                'The amount exceeds the open balance of invoice %s (€%s).',
                $invoice->number,
                number_format($invoice->balanceCents() / 100, 2),
            ));
        }

        $payment = DB::transaction(function () use ($data, $member, $amount, $invoice, $receivedBy): Payment {
            $payment = $this->payments->create([
                'uuid' => Str::uuid()->toString(),
                'member_id' => $member->id,
                'membership_id' => $data->membershipId,
                'invoice_id' => $invoice?->id,
                'type' => PaymentType::Charge->value,
                'status' => $data->status->value,
                'amount_cents' => $amount->cents,
                'method' => $data->method->value,
                'paid_at' => ($data->paidAt ?? CarbonImmutable::now())->toDateTimeString(),
                'reference' => $data->reference,
                'notes' => $data->notes,
                'received_by' => $receivedBy,
            ]);

            if ($invoice !== null && $data->status === PaymentStatus::Completed) {
                $this->invoiceService->applyPayment($invoice, $amount->cents);
            }

            if ($data->status === PaymentStatus::Completed) {
                PaymentRecorded::dispatch($payment);
            }

            return $payment;
        });

        return $payment->load(['member', 'invoice', 'membership.plan']);
    }

    /**
     * Corrects the date, method and amount of a recorded charge. A completed
     * charge that settled an invoice moves that invoice's paid balance with it.
     */
    public function revise(
        Payment $payment,
        int $amountCents,
        CarbonImmutable $paidAt,
        PaymentMethod $method,
    ): Payment {
        if ($amountCents <= 0) {
            throw DomainRuleViolationException::because('The payment amount must be greater than zero.');
        }

        if ($payment->type !== PaymentType::Charge) {
            throw DomainRuleViolationException::because('Only charges can be corrected. Refunds stay as they were recorded.');
        }

        $refunded = $this->payments->refundedCents($payment->id);
        if ($amountCents < $refunded) {
            throw DomainRuleViolationException::because('The amount cannot be lower than what has already been refunded.');
        }

        return DB::transaction(function () use ($payment, $amountCents, $paidAt, $method): Payment {
            $payment->update([
                'amount_cents' => $amountCents,
                'paid_at' => $paidAt->toDateTimeString(),
                'method' => $method->value,
            ]);

            if ($payment->invoice_id !== null && $payment->status === PaymentStatus::Completed) {
                $invoice = Invoice::query()->find($payment->invoice_id);
                if ($invoice !== null) {
                    $this->invoiceService->syncPaidFromPayments($invoice);
                }
            }

            return $payment->refresh()->load(['member.user', 'invoice', 'membership.plan']);
        });
    }

    /**
     * Removes a payment. Refunds of a deleted charge go with it, and the
     * linked invoice balance is recalculated from whatever payments remain.
     */
    public function forget(Payment $payment): void
    {
        DB::transaction(function () use ($payment): void {
            $invoiceId = $payment->invoice_id;

            if ($payment->type === PaymentType::Charge) {
                Payment::query()->where('refund_of', $payment->id)->delete();
            }

            $payment->delete();

            if ($invoiceId === null) {
                return;
            }

            $invoice = Invoice::query()->find($invoiceId);
            if ($invoice !== null && $invoice->status !== \App\Modules\Finance\Models\Enums\InvoiceStatus::Void) {
                $this->invoiceService->syncPaidFromPayments($invoice);
            }
        });
    }

    /**
     * Refunds a payment (full or partial). The linked invoice settlement is
     * reversed by the refunded amount.
     */
    public function refund(Payment $payment, int $amountCents, ?string $reason, int $refundedBy): Payment
    {
        if ($payment->type !== PaymentType::Charge) {
            throw DomainRuleViolationException::because('Only charges can be refunded.');
        }

        $alreadyRefunded = $this->payments->refundedCents($payment->id);
        $refundable = $payment->amount_cents - $alreadyRefunded;

        if ($amountCents <= 0 || $amountCents > $refundable) {
            throw DomainRuleViolationException::because(sprintf(
                'The refund amount must be between €0.01 and the refundable balance €%s.',
                number_format($refundable / 100, 2),
            ));
        }

        return DB::transaction(function () use ($payment, $amountCents, $reason, $refundedBy): Payment {
            $refund = $this->payments->create([
                'uuid' => Str::uuid()->toString(),
                'member_id' => $payment->member_id,
                'membership_id' => $payment->membership_id,
                'invoice_id' => $payment->invoice_id,
                'type' => PaymentType::Refund->value,
                'status' => PaymentStatus::Completed->value,
                'amount_cents' => $amountCents,
                'method' => $payment->method->value,
                'paid_at' => now()->toDateTimeString(),
                'reference' => 'REFUND-'.$payment->uuid,
                'notes' => $reason,
                'refund_of' => $payment->id,
                'received_by' => $refundedBy,
            ]);

            if ($payment->invoice_id !== null) {
                $invoice = Invoice::query()->findOrFail($payment->invoice_id);
                $this->invoiceService->reversePayment($invoice, $amountCents);
            }

            PaymentRefunded::dispatch($refund, $payment->load('member'));

            return $refund->load(['member', 'invoice', 'original']);
        });
    }

    /**
     * Validates that the invoice exists, is open and belongs to the member.
     */
    private function resolveInvoice(?int $invoiceId, int $memberId): ?Invoice
    {
        if ($invoiceId === null) {
            return null;
        }

        $invoice = $this->invoices->findById($invoiceId);

        if ($invoice === null) {
            throw DomainRuleViolationException::because('Invoice not found.');
        }

        if ($invoice->member_id !== $memberId) {
            throw DomainRuleViolationException::because('The invoice belongs to a different member.');
        }

        if (! $invoice->status->isOpen()) {
            throw DomainRuleViolationException::because(sprintf('Invoice %s is not open for payment.', $invoice->number));
        }

        return $invoice;
    }
}
