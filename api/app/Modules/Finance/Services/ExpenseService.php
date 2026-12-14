<?php

declare(strict_types=1);

namespace App\Modules\Finance\Services;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Repositories\Contracts\ExpenseRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ExpenseService
{
    public function __construct(
        private readonly ExpenseRepositoryContract $expenses,
    ) {}

    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return $this->expenses->paginate($params);
    }

    /**
     * @return Collection<int, ExpenseCategory>
     */
    public function categories(): Collection
    {
        return $this->expenses->categories();
    }

    /**
     * @param  array<string, mixed>  $data  validated request data
     */
    public function create(array $data, int $createdBy): Expense
    {
        return $this->expenses->create([
            ...$data,
            'created_by' => $createdBy,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Expense $expense, array $data): Expense
    {
        return $this->expenses->update($expense, $data);
    }

    public function delete(Expense $expense): void
    {
        $this->expenses->delete($expense);
    }

    public function createCategory(string $name, ?string $description): ExpenseCategory
    {
        return $this->expenses->createCategory($name, $description);
    }
}
