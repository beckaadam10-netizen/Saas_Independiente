<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case ReceivingOffers = 'receiving_offers';
    case OfferSelected = 'offer_selected';
    case AwaitingProfessionalConfirmation = 'awaiting_professional_confirmation';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Expired = 'expired';
    case Disputed = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Published => 'Publicada',
            self::ReceivingOffers => 'Recibiendo ofertas',
            self::OfferSelected => 'Oferta elegida',
            self::AwaitingProfessionalConfirmation => 'Esperando confirmación del profesional',
            self::Confirmed => 'Confirmada',
            self::InProgress => 'En curso',
            self::Completed => 'Completada',
            self::Cancelled => 'Cancelada',
            self::Expired => 'Vencida',
            self::Disputed => 'En disputa',
        };
    }

    /** Estados en los que los profesionales pueden ver la solicitud y ofertar. */
    public static function open(): array
    {
        return [self::Published, self::ReceivingOffers];
    }

    public function isOpen(): bool
    {
        return in_array($this, self::open(), true);
    }

    /** El cliente puede cancelar mientras no haya una contratación confirmada. */
    public function isCancellableByClient(): bool
    {
        return in_array($this, [self::Published, self::ReceivingOffers, self::OfferSelected, self::AwaitingProfessionalConfirmation], true);
    }
}
