<?php

namespace App\Jobs;

use App\Models\ServiceRequest;
use App\Models\Specialty;
use App\Services\GeoService;
use App\Services\Notifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Avisa a los profesionales cuya zona cubre una solicitud nueva (hasta 100, los más cercanos). */
class NotifyMatchingProfessionals implements ShouldQueue
{
    use Queueable;

    public function __construct(public int $requestId) {}

    public function handle(GeoService $geo): void
    {
        $request = ServiceRequest::find($this->requestId);
        if (! $request || ! $request->status->isOpen()) {
            return;
        }

        $specialtyIds = $request->specialty_id
            ? [$request->specialty_id]
            : Specialty::where('is_active', true)->whereHas('category', fn ($q) => $q->where('id', $request->category_id)->orWhere('parent_id', $request->category_id))->pluck('id')->all();
        if (! $specialtyIds) {
            return;
        }

        foreach ($geo->professionalsCovering($request->lat, $request->lng, $specialtyIds, 100) as $profile) {
            if ($profile->user_id === $request->client_id) {
                continue;
            }
            // Sin datos del cliente ni ubicación en el texto.
            Notifier::send($profile->user, 'Nueva solicitud cerca de ti', $request->title, route('professional.requests.show', $request->id, false));
        }
    }
}
