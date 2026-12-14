<?php

declare(strict_types=1);

namespace App\Modules\Payments\Models\Enums;

enum PaymentType: string
{
    case Charge = 'charge';
    case Refund = 'refund';

    public function isCharge(): bool
    {
        return $this === self::Charge;
    }
}
