<?php

declare(strict_types=1);

namespace App\Modules\Portal\Services;

use Illuminate\Http\Request;

/**
 * Builds the friendliest phone name the browser will give us.
 * Android often reports a model in the user agent or Client Hints.
 * iPhone Safari usually only says "iPhone"; when the screen size uniquely
 * matches a known model we use that, otherwise we keep the family name.
 */
final class PortalDeviceIdentity
{
    /** @var array<string, string> */
    private const APPLE_MODELS = [
        'iPhone12,1' => 'iPhone 11',
        'iPhone12,3' => 'iPhone 11 Pro',
        'iPhone12,5' => 'iPhone 11 Pro Max',
        'iPhone12,8' => 'iPhone SE (2nd generation)',
        'iPhone13,1' => 'iPhone 12 mini',
        'iPhone13,2' => 'iPhone 12',
        'iPhone13,3' => 'iPhone 12 Pro',
        'iPhone13,4' => 'iPhone 12 Pro Max',
        'iPhone14,4' => 'iPhone 13 mini',
        'iPhone14,5' => 'iPhone 13',
        'iPhone14,2' => 'iPhone 13 Pro',
        'iPhone14,3' => 'iPhone 13 Pro Max',
        'iPhone14,6' => 'iPhone SE (3rd generation)',
        'iPhone14,7' => 'iPhone 14',
        'iPhone14,8' => 'iPhone 14 Plus',
        'iPhone15,2' => 'iPhone 14 Pro',
        'iPhone15,3' => 'iPhone 14 Pro Max',
        'iPhone15,4' => 'iPhone 15',
        'iPhone15,5' => 'iPhone 15 Plus',
        'iPhone16,1' => 'iPhone 15 Pro',
        'iPhone16,2' => 'iPhone 15 Pro Max',
        'iPhone17,3' => 'iPhone 16',
        'iPhone17,4' => 'iPhone 16 Plus',
        'iPhone17,1' => 'iPhone 16 Pro',
        'iPhone17,2' => 'iPhone 16 Pro Max',
        'iPhone17,5' => 'iPhone 16e',
        'iPhone18,3' => 'iPhone 17',
        'iPhone18,4' => 'iPhone 17 Plus',
        'iPhone18,1' => 'iPhone 17 Pro',
        'iPhone18,2' => 'iPhone 17 Pro Max',
    ];

    /** @var array<string, string> */
    private const ANDROID_MODELS = [
        'SM-S911' => 'Samsung Galaxy S23',
        'SM-S916' => 'Samsung Galaxy S23+',
        'SM-S918' => 'Samsung Galaxy S23 Ultra',
        'SM-S921' => 'Samsung Galaxy S24',
        'SM-S926' => 'Samsung Galaxy S24+',
        'SM-S928' => 'Samsung Galaxy S24 Ultra',
        'SM-S931' => 'Samsung Galaxy S25',
        'SM-S936' => 'Samsung Galaxy S25+',
        'SM-S938' => 'Samsung Galaxy S25 Ultra',
        'SM-A546' => 'Samsung Galaxy A54',
        'SM-A556' => 'Samsung Galaxy A55',
        'SM-A356' => 'Samsung Galaxy A35',
        'SM-A156' => 'Samsung Galaxy A15',
        'Pixel 7' => 'Google Pixel 7',
        'Pixel 7 Pro' => 'Google Pixel 7 Pro',
        'Pixel 8' => 'Google Pixel 8',
        'Pixel 8 Pro' => 'Google Pixel 8 Pro',
        'Pixel 8a' => 'Google Pixel 8a',
        'Pixel 9' => 'Google Pixel 9',
        'Pixel 9 Pro' => 'Google Pixel 9 Pro',
        'Pixel 9a' => 'Google Pixel 9a',
    ];

    /**
     * Unique CSS-pixel sizes. Shared sizes stay as "iPhone".
     *
     * @var array<string, string>
     */
    private const IPHONE_SCREENS = [
        '402x874@3' => 'iPhone 16 Pro',
        '440x956@3' => 'iPhone 16 Pro Max',
    ];

    /**
     * @return array{platform: ?string, browser: ?string, model: ?string, label: string}
     */
    public static function fromRequest(Request $request): array
    {
        $userAgent = (string) $request->userAgent();
        [$platform, $browser] = PortalAuthService::parseUserAgent($userAgent);

        $clientModel = self::clean((string) $request->input('device_model', ''));
        $clientPlatform = self::clean((string) $request->input('device_platform', ''));
        if ($platform === null && $clientPlatform !== '') {
            $platform = $clientPlatform;
        }

        $model = self::friendlyModel($clientModel)
            ?? self::androidModelFromUa($userAgent)
            ?? self::iphoneFromScreen(
                $userAgent,
                (int) $request->input('screen_width', 0),
                (int) $request->input('screen_height', 0),
                (float) $request->input('screen_dpr', 0),
            )
            ?? self::familyFromUa($userAgent);

        return [
            'platform' => $platform,
            'browser' => $browser,
            'model' => $model,
            'label' => self::label($model, $platform, $browser),
        ];
    }

    public static function label(?string $model, ?string $platform, ?string $browser): string
    {
        $parts = array_values(array_filter([
            $model,
            $model === null ? $platform : null,
            $browser,
        ], fn (?string $part): bool => filled($part)));

        return $parts === [] ? 'Unknown device' : implode(' · ', $parts);
    }

    private static function friendlyModel(string $raw): ?string
    {
        if ($raw === '') {
            return null;
        }

        if (isset(self::APPLE_MODELS[$raw])) {
            return self::APPLE_MODELS[$raw];
        }

        foreach (self::ANDROID_MODELS as $code => $name) {
            if (strcasecmp($raw, $code) === 0 || str_starts_with(strtoupper($raw), strtoupper($code))) {
                return $name;
            }
        }

        if (preg_match('/^iPhone$/i', $raw) === 1) {
            return 'iPhone';
        }

        return $raw;
    }

    private static function androidModelFromUa(string $userAgent): ?string
    {
        if (preg_match('/Android [^;]+; ([^;)]+?)(?: Build\/|;|\))/i', $userAgent, $match) !== 1) {
            return null;
        }

        $raw = self::clean($match[1]);
        if ($raw === '' || preg_match('/^(wv|Mobile|U|Android)$/i', $raw) === 1) {
            return null;
        }

        return self::friendlyModel($raw);
    }

    private static function iphoneFromScreen(string $userAgent, int $width, int $height, float $dpr): ?string
    {
        if (preg_match('/iPhone/i', $userAgent) !== 1 || $width < 1 || $height < 1) {
            return null;
        }

        $short = min($width, $height);
        $long = max($width, $height);
        $ratio = (int) round($dpr > 0 ? $dpr : 3);
        $key = $short.'x'.$long.'@'.$ratio;

        return self::IPHONE_SCREENS[$key] ?? null;
    }

    private static function familyFromUa(string $userAgent): ?string
    {
        return match (true) {
            (bool) preg_match('/iPhone/i', $userAgent) => 'iPhone',
            (bool) preg_match('/iPad/i', $userAgent) => 'iPad',
            (bool) preg_match('/Android/i', $userAgent) => 'Android',
            default => null,
        };
    }

    private static function clean(string $value): string
    {
        return trim(preg_replace('/\s+/', ' ', $value) ?? '');
    }
}
