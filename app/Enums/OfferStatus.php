<?php

namespace App\Enums;

enum OfferStatus: string
{
    case Pending = 'pending';
    case Selected = 'selected';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case Expired = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Selected => 'Elegida',
            self::Rejected => 'No elegida',
            self::Withdrawn => 'Retirada',
            self::Expired => 'Vencida',
        };
    }
}
