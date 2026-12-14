<?php

declare(strict_types=1);

namespace App\Modules\Settings\Services;

use App\Modules\Settings\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Reads and writes typed gym settings. Values are cached and served with
 * registry defaults when no row exists yet.
 */
class SettingsService
{
    private const CACHE_KEY = 'settings.all';

    private const CACHE_TTL = 3600;

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $values = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function (): array {
            return $this->load();
        });

        // Registry keys added after this cache entry was written (e.g. a
        // deployed upgrade shipping new settings) fall back to their
        // defaults instead of raising "undefined array key" until the
        // cache expires.
        foreach (SettingsRegistry::definitions() as $key => $definition) {
            if (! array_key_exists($key, $values)) {
                $values[$key] = $definition['default'];
            }
        }

        return $values;
    }

    /**
     * @return array<string, mixed>
     */
    private function load(): array
    {
        $stored = Setting::query()->pluck('value', 'key');

        $values = [];
        foreach (SettingsRegistry::definitions() as $key => $definition) {
            $values[$key] = $this->cast($stored[$key] ?? null, $definition['type'], $definition['default']);
        }

        return $values;
    }

    public function get(string $key): mixed
    {
        $definition = SettingsRegistry::definition($key);

        if ($definition === null) {
            throw new \InvalidArgumentException(sprintf('Unknown setting key "%s".', $key));
        }

        return $this->all()[$key] ?? $definition['default'];
    }

    public function getInt(string $key): int
    {
        return (int) $this->get($key);
    }

    public function getBool(string $key): bool
    {
        return (bool) $this->get($key);
    }

    public function getFloat(string $key): float
    {
        return (float) $this->get($key);
    }

    /**
     * Persists a batch of settings after validation against the registry.
     *
     * @param  array<string, mixed>  $values
     */
    public function update(array $values): array
    {
        $unknown = array_diff(array_keys($values), array_keys(SettingsRegistry::definitions()));

        if ($unknown !== []) {
            throw new \InvalidArgumentException('Unknown setting keys: '.implode(', ', $unknown));
        }

        DB::transaction(function () use ($values): void {
            foreach ($values as $key => $value) {
                $definition = SettingsRegistry::definition($key);
                $serialized = $this->serialize($value, $definition['type']);

                Setting::query()->updateOrCreate(
                    ['key' => $key],
                    ['value' => $serialized, 'type' => $definition['type'], 'group' => $definition['group']],
                );
            }
        });

        Cache::forget(self::CACHE_KEY);

        return $this->all();
    }

    /**
     * Settings grouped for the UI, with metadata from the registry.
     *
     * @return array<string, array<int, array{key: string, label: string, type: string, value: mixed}>>
     */
    public function grouped(bool $includeSensitive = false): array
    {
        $values = $this->all();
        $groups = [];

        foreach (SettingsRegistry::definitions() as $key => $definition) {
            if (! $includeSensitive && in_array($definition['group'], SettingsRegistry::SENSITIVE_GROUPS, true)) {
                continue;
            }

            $groups[$definition['group']][] = [
                'key' => $key,
                'label' => $definition['label'],
                'type' => $definition['type'],
                'value' => $values[$key],
            ];
        }

        return $groups;
    }

    private function cast(?string $stored, string $type, mixed $default): mixed
    {
        if ($stored === null) {
            return $default;
        }

        return match ($type) {
            SettingsRegistry::TYPE_INT => (int) $stored,
            SettingsRegistry::TYPE_FLOAT => (float) $stored,
            SettingsRegistry::TYPE_BOOL => in_array($stored, ['1', 'true', 'on'], true),
            default => (string) $stored,
        };
    }

    private function serialize(mixed $value, string $type): string
    {
        return match ($type) {
            SettingsRegistry::TYPE_BOOL => $value ? '1' : '0',
            SettingsRegistry::TYPE_INT => (string) (int) $value,
            SettingsRegistry::TYPE_FLOAT => (string) (float) $value,
            default => (string) $value,
        };
    }
}
