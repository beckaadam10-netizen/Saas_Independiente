<?php

namespace App\Enums;

enum WalletTransactionType: string
{
    case Recharge = 'recharge';
    case HiringCharge = 'hiring_charge';
    case PromotionCharge = 'promotion_charge';
    case Refund = 'refund';
    case PromotionalCredit = 'promotional_credit';
    case AdministrativeAdjustment = 'administrative_adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Recharge => 'Recarga',
            self::HiringCharge => 'Contratación confirmada',
            self::PromotionCharge => 'Promoción',
            self::Refund => 'Devolución',
            self::PromotionalCredit => 'Créditos promocionales',
            self::AdministrativeAdjustment => 'Ajuste administrativo',
        };
    }

    /** Tipos que son cobros y por tanto pueden devolverse. */
    public function isRefundableCharge(): bool
    {
        return $this === self::HiringCharge || $this === self::PromotionCharge;
    }
}
