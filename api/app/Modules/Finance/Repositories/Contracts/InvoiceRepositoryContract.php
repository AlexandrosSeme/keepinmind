<?php

declare(strict_types=1);

namespace App\Modules\Finance\Repositories\Contracts;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Finance\Models\Invoice;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface InvoiceRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator;

    public function findById(int $id): ?Invoice;

    /**
     * @return Collection<int, Invoice>
     */
    public function openForMember(int $memberId): Collection;

    /**
     * Open (unsettled) invoices ordered by due date — the "debts" view.
     *
     * @return Collection<int, Invoice>
     */
    public function openDebts(?int $limit = null, ?int $memberId = null): Collection;

    /**
     * @return array{count: int, open_cents: int, overdue_cents: int, members: int}
     */
    public function debtSummary(): array;

    public function nextNumber(): string;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Invoice;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Invoice $invoice, array $attributes): Invoice;

    /**
     * @return array<int, Invoice>
     */
    public function markOverdue(): array;
}
