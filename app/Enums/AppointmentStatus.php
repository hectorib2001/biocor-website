<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Scheduled = 'scheduled';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Scheduled => 'Programada',
            self::Confirmed => 'Confirmada',
            self::InProgress => 'En curso',
            self::Completed => 'Completada',
            self::Cancelled => 'Cancelada',
            self::NoShow => 'No se presentó',
        };
    }

    public function isCancellable(): bool
    {
        return ! in_array($this, [self::Completed, self::Cancelled], true);
    }

    public function color(): string
    {
        return match ($this) {
            self::Scheduled => 'grey',
            self::Confirmed, self::Completed => 'green',
            self::InProgress => 'clay',
            self::Cancelled, self::NoShow => 'danger',
        };
    }
}
