<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\MarketplaceNotification;
use Illuminate\Support\Facades\DB;

/** Envía notificaciones DESPUÉS de confirmar la transacción: si se revierte, no se notifica nada. */
class Notifier
{
    public static function send(?User $user, string $title, string $body, ?string $url = null): void
    {
        if (! $user) {
            return;
        }
        DB::afterCommit(fn () => $user->notify(new MarketplaceNotification($title, $body, $url)));
    }
}
