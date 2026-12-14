<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Repositories\Contracts;

use App\Core\Shared\Http\QueryParameters;
use App\Modules\Attendance\Models\EntranceLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface EntranceLogRepositoryContract
{
    public function paginate(QueryParameters $params): LengthAwarePaginator;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): EntranceLog;
}
