<?php

declare(strict_types=1);

namespace App\Modules\Attendance\Models\Enums;

enum VisitMethod: string
{
    case Qr = 'qr';
    case Card = 'card';
    case Manual = 'manual';
    case SelfScan = 'self_scan';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Qr->value => 'QR code',
            self::Card->value => 'Card',
            self::Manual->value => 'Manual',
            self::SelfScan->value => 'Self scan (app)',
        ];
    }
}
