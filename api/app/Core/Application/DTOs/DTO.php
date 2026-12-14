<?php

declare(strict_types=1);

namespace App\Core\Application\DTOs;

use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;
use ReflectionClass;

/**
 * Base for explicitly typed data transfer objects.
 *
 * DTOs carry validated data between the presentation and application layers.
 * Properties are readonly and typed; unstructured arrays never travel
 * through the layers.
 */
abstract class DTO
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): static
    {
        $reflection = new ReflectionClass(static::class);
        $constructor = $reflection->getConstructor();
        $arguments = [];

        foreach ($constructor->getParameters() as $parameter) {
            $name = $parameter->getName();
            $snake = strtolower((string) preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $name));
            $hasValue = array_key_exists($name, $data) || array_key_exists($snake, $data);

            if (! $hasValue) {
                if ($parameter->isDefaultValueAvailable()) {
                    $arguments[] = $parameter->getDefaultValue();
                    continue;
                }

                if (! $parameter->allowsNull()) {
                    throw new InvalidArgumentException(sprintf('Missing required DTO field "%s" for %s.', $name, static::class));
                }

                $arguments[] = null;
                continue;
            }

            $value = $data[$name] ?? $data[$snake];
            $arguments[] = self::cast($value, $parameter->getType()->getName(), $value);
        }

        return $reflection->newInstanceArgs($arguments);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [];
        $reflection = new ReflectionClass($this);

        foreach ($reflection->getProperties() as $property) {
            $value = $property->getValue($this);
            $result[$property->getName()] = match (true) {
                $value instanceof BackedEnum => $value->value,
                $value instanceof CarbonInterface => $value->format('Y-m-d H:i:s'),
                $value instanceof self => $value->toArray(),
                default => $value,
            };
        }

        return $result;
    }

    private static function cast(mixed $value, string $type, mixed $raw): mixed
    {
        // A present null must stay null. Casting it first turns emails and
        // dates into empty strings and then into "now".
        if ($value === null) {
            return null;
        }

        // Enum-backed properties are constructed from their scalar value.
        if ((is_string($value) || is_int($value)) && is_a($type, \BackedEnum::class, true)) {
            return $type::from($value);
        }

        return match ($type) {
            'int' => (int) $value,
            'float' => (float) $value,
            'string' => (string) $value,
            'bool' => (bool) $value,
            CarbonImmutable::class, CarbonInterface::class => CarbonImmutable::parse((string) $raw),
            default => $value,
        };
    }
}
