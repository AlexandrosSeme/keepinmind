<?php

declare(strict_types=1);

namespace App\Modules\Finance\Repositories\Contracts;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ExpenseRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator;

    /**
     * @return Collection<int, ExpenseCategory>
     */
    public function categories(): Collection;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Expense;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(Expense $expense, array $attributes): Expense;

    public function delete(Expense $expense): void;

    public function createCategory(string $name, ?string $description): ExpenseCategory;
}
