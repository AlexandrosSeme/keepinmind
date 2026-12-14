<?php

declare(strict_types=1);

namespace App\Modules\Finance\Controllers;

use App\Core\Domain\ValueObjects\Money;
use App\Core\Shared\Http\Controllers\Controller;
use App\Core\Shared\Http\QueryParameters;
use App\Modules\Finance\Models\Expense;
use App\Modules\Finance\Requests\StoreExpenseRequest;
use App\Modules\Finance\Requests\UpdateExpenseRequest;
use App\Modules\Finance\Resources\ExpenseCategoryResource;
use App\Modules\Finance\Resources\ExpenseResource;
use App\Modules\Finance\Services\ExpenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExpenseController extends Controller
{
    public function __construct(
        private readonly ExpenseService $expenses,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $params = QueryParameters::fromRequest($request, 'spent_at', ['category_id', 'from', 'to']);

        return ExpenseResource::collection($this->expenses->paginate($params));
    }

    public function store(StoreExpenseRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $validated['amount_cents'] = Money::fromDecimal((string) $validated['amount'])->cents;
        unset($validated['amount']);

        $expense = $this->expenses->create($validated, (int) $request->user()->id);

        return $this->created(new ExpenseResource($expense->loadMissing('category')));
    }

    public function update(UpdateExpenseRequest $request, Expense $expense): JsonResponse
    {
        $validated = $request->validated();

        if (isset($validated['amount'])) {
            $validated['amount_cents'] = Money::fromDecimal((string) $validated['amount'])->cents;
            unset($validated['amount']);
        }

        $expense = $this->expenses->update($expense, $validated);

        return $this->ok(new ExpenseResource($expense->loadMissing('category')));
    }

    public function destroy(Request $request, Expense $expense): JsonResponse
    {
        $this->expenses->delete($expense);

        return $this->noContent();
    }

    public function categories(Request $request): AnonymousResourceCollection
    {
        return ExpenseCategoryResource::collection($this->expenses->categories());
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:expense_categories,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $category = $this->expenses->createCategory($validated['name'], $validated['description'] ?? null);

        return $this->created(new ExpenseCategoryResource($category));
    }
}
