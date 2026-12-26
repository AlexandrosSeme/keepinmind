<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Services;

use MaxMind\Db\Reader;

class IpArea
{
    private array $readers = [];

    private array $areas = [];

    public function lookup(?string $ip): ?string
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) {
            return null;
        }
        if (array_key_exists($ip, $this->areas)) {
            return $this->areas[$ip];
        }

        $version = str_contains($ip, ':') ? 6 : 4;
        $path = storage_path("app/private/geoip/dbip-city-ipv{$version}.mmdb");
        if (! is_readable($path)) {
            return null;
        }

        try {
            $reader = $this->readers[$version] ??= new Reader($path);
            $record = $reader->get($ip);
            $parts = array_unique(array_filter([$record['city'] ?? null, $record['state1'] ?? null, $record['country_code'] ?? null]));

            return $this->areas[$ip] = $parts ? implode(', ', $parts) : null;
        } catch (\Exception $error) {
            report($error);

            return $this->areas[$ip] = null;
        }
    }

    public function __destruct()
    {
        foreach ($this->readers as $reader) {
            $reader->close();
        }
    }
}
