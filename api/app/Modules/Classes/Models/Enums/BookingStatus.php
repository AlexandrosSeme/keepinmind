<?php

declare(strict_types=1);

namespace App\Modules\Classes\Models\Enums;

enum BookingStatus: string
{
    case Booked = 'booked';
    case Attended = 'attended';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    public function isActive(): bool
    {
        return $this === self::Booked || $this === self::Attended;
    }
}
