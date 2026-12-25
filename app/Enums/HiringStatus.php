<?php

namespace App\Enums;

enum HiringStatus: string
{
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Confirmada',
            self::InProgress => 'En curso',
            self::Completed => 'Completada',
            self::Cancelled => 'Cancelada',
        };
    }

    public function isActive(): bool
    {
        return $this === self::Confirmed || $this === self::InProgress;
    }

    public function requestStatus(): RequestStatus
    {
        return RequestStatus::from($this->value);
    }
}
