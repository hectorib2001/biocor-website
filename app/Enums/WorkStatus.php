<?php

namespace App\Enums;

/**
 * Shared status for appointment_services / attentions:
 * a service goes from pending -> in_progress -> completed (or cancelled).
 */
enum WorkStatus: string
{
    case Pending = 'pending';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::InProgress => 'En curso',
            self::Completed => 'Completado',
            self::Cancelled => 'Cancelado',
        };
    }
}
