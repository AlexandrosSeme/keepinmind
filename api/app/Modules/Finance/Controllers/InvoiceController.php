<?php

declare(strict_types=1);

namespace App\Modules\Finance\Controllers;

use App\Core\Domain\ValueObjects\Money;
use App\Core\Shared\Http\Controllers\Controller;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Finance\Models\Invoice;
use App\Modules\Finance\Repositories\Contracts\InvoiceRepositoryContract;
use App\Modules\Finance\Requests\StoreInvoiceRequest;
use App\Modules\Finance\Requests\UpdateInvoiceContactRequest;
use App\Modules\Finance\Requests\UpdateInvoiceScheduleRequest;
use App\Modules\Finance\Resources\InvoiceResource;
use App\Modules\Finance\Services\InvoiceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceRepositoryContract $invoices,
        private readonly InvoiceService $invoiceService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $params = QueryParameters::fromRequest($request, 'issue_date', ['status', 'member_id', 'from', 'to', 'open']);

        return InvoiceResource::collection($this->invoices->paginate($params));
    }

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $invoice = $this->invoiceService->issueBalance(
            (int) $validated['member_id'],
            CarbonImmutable::parse($validated['due_date']),
            Money::fromDecimal((string) $validated['amount'])->cents,
            (int) $request->user()->id,
        );

        return $this->created(new InvoiceResource($invoice));
    }

    public function update(UpdateInvoiceScheduleRequest $request, Invoice $invoice): JsonResponse
    {
        $validated = $request->validated();

        $invoice = $this->invoiceService->reschedule(
            $invoice,
            CarbonImmutable::parse($validated['due_date']),
            Money::fromDecimal((string) $validated['balance'])->cents,
        );

        return $this->ok(new InvoiceResource($invoice));
    }

    public function destroy(Invoice $invoice): JsonResponse
    {
        $this->invoiceService->discard($invoice);

        return $this->noContent();
    }

    public function show(Invoice $invoice): JsonResponse
    {
        return $this->ok(new InvoiceResource($invoice->loadMissing(['member.user', 'items.membership.plan'])));
    }

    /**
     * The "debts" view: open invoices with remaining balance.
     */
    public function debts(Request $request): JsonResponse
    {
        $limit = $request->integer('limit', 20);
        $memberId = $request->filled('member_id') ? $request->integer('member_id') : null;

        return response()->json([
            'data' => [
                'summary' => $this->invoices->debtSummary(),
                'invoices' => InvoiceResource::collection($this->invoices->openDebts($limit, $memberId))->resolve(),
            ],
        ]);
    }

    public function void(Request $request, Invoice $invoice): JsonResponse
    {
        $invoice = $this->invoiceService->void($invoice);

        return $this->ok(new InvoiceResource($invoice->loadMissing(['member.user', 'items'])));
    }

    /**
     * Records the last time the member was contacted about this debt.
     */
    public function updateContact(UpdateInvoiceContactRequest $request, Invoice $invoice): JsonResponse
    {
        $invoice->update([
            'last_contact' => $request->date('last_contact')?->toDateString(),
        ]);

        return $this->ok(new InvoiceResource($invoice->loadMissing(['member.user', 'items.membership.plan'])));
    }
}
