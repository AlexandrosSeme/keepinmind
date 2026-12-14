<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models\Enums;

enum EntranceType: string
{
    case QrScan = 'qr_scan';
    case Manual = 'manual';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::QrScan->value => 'QR scan',
            self::Manual->value => 'Manual',
        ];
    }

    public static function fromVisitMethod(VisitMethod $method): self
    {
        return match ($method) {
            VisitMethod::Qr, VisitMethod::SelfScan => self::QrScan,
            VisitMethod::Card, VisitMethod::Manual => self::Manual,
        };
    }
}
