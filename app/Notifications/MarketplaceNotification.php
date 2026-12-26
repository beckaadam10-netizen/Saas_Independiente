<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/** Notificación dentro de la app (canal base de datos). Sin datos sensibles en el texto. */
class MarketplaceNotification extends Notification
{
    public function __construct(public string $title, public string $body, public ?string $url = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->body, 'url' => $this->url];
    }
}
