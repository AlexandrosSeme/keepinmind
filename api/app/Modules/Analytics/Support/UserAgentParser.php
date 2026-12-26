<?php

declare(strict_types=1);

namespace App\Modules\Analytics\Support;

final class UserAgentParser
{
    /**
     * @return array{device: string, os: string, browser: string}
     */
    public static function parse(?string $userAgent): array
    {
        $ua = $userAgent ?? '';

        return [
            'device' => self::device($ua),
            'os' => self::os($ua),
            'browser' => self::browser($ua),
        ];
    }

    private static function device(string $ua): string
    {
        if (preg_match('/iPad|Tablet|PlayBook|Silk|(Android(?!.*Mobile))/i', $ua) === 1) {
            return 'tablet';
        }

        if (preg_match('/Mobile|iPhone|Android|webOS|BlackBerry|IEMobile|Opera Mini/i', $ua) === 1) {
            return 'mobile';
        }

        return 'desktop';
    }

    private static function os(string $ua): string
    {
        return match (true) {
            preg_match('/iPhone|iPad|iPod/i', $ua) === 1 => 'iOS',
            preg_match('/Android/i', $ua) === 1 => 'Android',
            preg_match('/Windows/i', $ua) === 1 => 'Windows',
            preg_match('/Mac OS X|Macintosh/i', $ua) === 1 => 'macOS',
            preg_match('/Linux/i', $ua) === 1 => 'Linux',
            default => 'Unknown',
        };
    }

    private static function browser(string $ua): string
    {
        return match (true) {
            preg_match('/Edg(?:A|iOS)?\//i', $ua) === 1 => 'Edge',
            preg_match('/OPR\/|Opera/i', $ua) === 1 => 'Opera',
            preg_match('/(?:Chrome|CriOS)\//i', $ua) === 1 && preg_match('/Chromium/i', $ua) !== 1 => 'Chrome',
            preg_match('/(?:Firefox|FxiOS)\//i', $ua) === 1 => 'Firefox',
            preg_match('/Safari\//i', $ua) === 1 => 'Safari',
            default => 'Unknown',
        };
    }
}
