<?php

declare(strict_types=1);

namespace App\Modules\Classes\Services;

use App\Core\Domain\Exceptions\DomainRuleViolationException;
use App\Modules\Classes\Models\ClassType;
use App\Modules\Classes\Repositories\Contracts\ClassTypeRepositoryContract;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ClassTypeService
{
    public function __construct(
        private readonly ClassTypeRepositoryContract $types,
    ) {}

    /**
     * @return Collection<int, ClassType>
     */
    public function list(bool $includeInactive = false): Collection
    {
        return $this->types->all(! $includeInactive);
    }

    /**
     * @param  array<string, mixed>  $data  validated request data
     */
    public function create(array $data): ClassType
    {
        if ($this->nameTaken((string) $data['name'])) {
            throw DomainRuleViolationException::because('A class type with this name already exists.');
        }

        return $this->types->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(ClassType $type, array $data): ClassType
    {
        if (($data['name'] ?? null) !== null && $data['name'] !== $type->name && $this->nameTaken((string) $data['name'])) {
            throw DomainRuleViolationException::because('A class type with this name already exists.');
        }

        return $this->types->update($type, $data);
    }

    private function nameTaken(string $name): bool
    {
        return ClassType::query()->where('name', $name)->exists();
    }
}
