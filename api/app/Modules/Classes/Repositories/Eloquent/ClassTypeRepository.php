<?php

declare(strict_types=1);

namespace App\Modules\Classes\Repositories\Eloquent;

use App\Modules\Classes\Models\ClassType;
use App\Modules\Classes\Repositories\Contracts\ClassTypeRepositoryContract;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ClassTypeRepository implements ClassTypeRepositoryContract
{
    public function all(bool $onlyActive = true): Collection
    {
        return ClassType::query()
            ->when($onlyActive, fn ($query) => $query->where('is_active', true))
            ->orderBy('name')
            ->get();
    }

    public function findById(int $id): ?ClassType
    {
        return ClassType::query()->find($id);
    }

    public function create(array $attributes): ClassType
    {
        return ClassType::query()->create([
            ...$attributes,
            'slug' => Str::slug($attributes['name']),
        ]);
    }

    public function update(ClassType $type, array $attributes): ClassType
    {
        $type->fill($attributes)->save();

        return $type->refresh();
    }
}
