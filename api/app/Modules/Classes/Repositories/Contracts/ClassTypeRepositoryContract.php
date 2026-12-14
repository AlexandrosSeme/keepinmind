<?php

declare(strict_types=1);

namespace App\Modules\Classes\Repositories\Contracts;

use App\Modules\Classes\Models\ClassSession;
use App\Modules\Classes\Models\ClassType;
use Illuminate\Support\Collection;

interface ClassTypeRepositoryContract
{
    /**
     * @return Collection<int, ClassType>
     */
    public function all(bool $onlyActive = true): Collection;

    public function findById(int $id): ?ClassType;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): ClassType;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function update(ClassType $type, array $attributes): ClassType;
}
