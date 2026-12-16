<?php

declare(strict_types=1);

namespace App\Modules\Payments\Controllers;

use App\Core\Audit\Services\AuditTrail;
use App\Core\Domain\ValueObjects\Money;
use App\Core\Shared\Http\Controllers\Controller;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Payments\Models\Enums\PaymentMethod;
use App\Modules\Payments\Models\Enums\PaymentStatus;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Requests\RefundPaymentRequest;
use App\Modules\Payments\Requests\StorePaymentRequest;
use App\Modules\Payments\Requests\UpdatePaymentRequest;
use App\Modules\Payments\DTOs\PaymentData;
use App\Modules\Payments\Resources\PaymentResource;
use App\Modules\Payments\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentService $payments,
        private readonly AuditTrail $audit,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $params = QueryParameters::fromRequest($request, 'paid_at', ['method', 'type', 'member_id', 'invoice_id', 'from', 'to']);

        return PaymentResource::collection($this->payments->paginate($params));
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $payment = $this->payments->record(
            new PaymentData(
                memberId: (int) $validated['member_id'],
                amountCents: Money::fromDecimal((string) $validated['amount'])->cents,
                method: PaymentMethod::from($validated['method']),
                status: isset($validated['status'])
                    ? PaymentStatus::from($validated['status'])
                    : PaymentStatus::Completed,
                invoiceId: isset($validated['invoice_id']) ? (int) $validated['invoice_id'] : null,
                membershipId: isset($validated['membership_id']) ? (int) $validated['membership_id'] : null,
                paidAt: isset($validated['paid_at']) ? \Carbon\CarbonImmutable::parse($validated['paid_at']) : null,
                reference: $validated['reference'] ?? null,
                notes: $validated['notes'] ?? null,
            ),
            (int) $request->user()->id,
        );

        $this->audit->record('payment.recorded', Payment::class, (int) $payment->id, [
            'member_id' => (int) $validated['member_id'],
            'amount' => $validated['amount'],
            'method' => $validated['method'],
        ], $request);

        return $this->created(new PaymentResource($payment));
    }

    public function update(UpdatePaymentRequest $request, Payment $payment): JsonResponse
    {
        $validated = $request->validated();

        $payment = $this->payments->revise(
            $payment,
            Money::fromDecimal((string) $validated['amount'])->cents,
            \Carbon\CarbonImmutable::parse($validated['paid_at']),
            PaymentMethod::from($validated['method']),
        );

        $this->audit->record('payment.updated', Payment::class, (int) $payment->id, [
            'amount' => $validated['amount'],
            'paid_at' => $validated['paid_at'],
        ], $request);

        return $this->ok(new PaymentResource($payment));
    }

    public function destroy(Request $request, Payment $payment): JsonResponse
    {
        $context = [
            'member_id' => (int) $payment->member_id,
            'amount_cents' => (int) $payment->amount_cents,
        ];
        $id = (int) $payment->id;

        $this->payments->forget($payment);
        $this->audit->record('payment.deleted', Payment::class, $id, $context, $request);

        return $this->noContent();
    }

    public function show(Payment $payment): JsonResponse
    {
        return $this->ok(new PaymentResource($payment->loadMissing(['member.user', 'invoice', 'membership.plan', 'original'])));
    }

    public function refund(RefundPaymentRequest $request, Payment $payment): JsonResponse
    {
        $refund = $this->payments->refund(
            $payment,
            Money::fromDecimal((string) $request->string('amount'))->cents,
            $request->string('reason')->toString(),
            (int) $request->user()->id,
        );

        $this->audit->record('payment.refunded', Payment::class, (int) $refund->id, [
            'original_payment_id' => (int) $payment->id,
            'amount' => $request->string('amount')->toString(),
        ], $request);

        return $this->created(new PaymentResource($refund));
    }
}
