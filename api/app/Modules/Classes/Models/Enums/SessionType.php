<?php

declare(strict_types=1);

namespace App\Modules\Classes\Models\Enums;

enum SessionType: string
{
    case Class_ = 'class';
    case PersonalTraining = 'personal_training';
    case Appointment = 'appointment';
    case Event = 'event';

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return [
            self::Class_->value => 'Class',
            self::PersonalTraining->value => 'Personal training',
            self::Appointment->value => 'Appointment',
            self::Event->value => 'Event',
        ];
    }
}
