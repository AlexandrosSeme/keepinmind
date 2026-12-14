<?php

declare(strict_types=1);

namespace App\Modules\Payments\Repositories\Contracts;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Payments\Models\Payment;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PaymentRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator;

    public function findById(int $id): ?Payment;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Payment;

    /**
     * Total refunded against the given payment, in cents.
     */
    public function refundedCents(int $paymentId): int;

    /**
     * Net revenue (charges - refunds) per month for the given months.
     *
     * @return array<int, array{month: string, revenue_cents: int}>
     */
    public function monthlyRevenue(int $months, ?int $memberId = null): array;

    /**
     * @return array<string, int>
     */
    public function revenueByMethod(string $from, string $to): array;
}
