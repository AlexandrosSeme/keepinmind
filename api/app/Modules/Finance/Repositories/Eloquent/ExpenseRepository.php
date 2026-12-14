<?php

declare(strict_types=1);

namespace App\Modules\Finance\Repositories\Eloquent;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Finance\Repositories\Contracts\ExpenseRepositoryContract;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ExpenseRepository implements ExpenseRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator
    {
        return Expense::query()
            ->with('category')
            ->when($params->search !== null, function ($query) use ($params) {
                $term = '%'.$params->search.'%';
                $query->where('description', 'like', $term);
            })
            ->when(isset($params->filters['category_id']), fn ($query) => $query->where('category_id', (int) $params->filters['category_id']))
            ->when(isset($params->filters['from']), fn ($query) => $query->whereDate('spent_at', '>=', $params->filters['from']))
            ->when(isset($params->filters['to']), fn ($query) => $query->whereDate('spent_at', '<=', $params->filters['to']))
            ->orderBy($params->sort, $params->direction)
            ->paginate($params->perPage, page: $params->page);
    }

    public function categories(): Collection
    {
        return ExpenseCategory::query()->orderBy('name')->get();
    }

    public function create(array $attributes): Expense
    {
        return Expense::query()->create($attributes);
    }

    public function update(Expense $expense, array $attributes): Expense
    {
        $expense->fill($attributes)->save();

        return $expense->refresh();
    }

    public function delete(Expense $expense): void
    {
        $expense->delete();
    }

    public function createCategory(string $name, ?string $description): ExpenseCategory
    {
        return ExpenseCategory::query()->create(['name' => $name, 'description' => $description]);
    }
}
