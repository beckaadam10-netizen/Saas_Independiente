<?php

namespace App\Support;

use App\Enums\OfferStatus;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestAttachment;
use App\Services\GeoService;

/** Qué ve cada parte de una solicitud. */
final class RequestPresenter
{
    private static function base(ServiceRequest $r): array
    {
        return [
            'id' => $r->id,
            'title' => $r->title,
            'description' => $r->description,
            'category' => $r->category?->name,
            'specialty' => $r->specialty?->name,
            'budget' => (string) $r->budget,
            'needed_on' => $r->needed_on?->format('Y-m-d'),
            'status' => $r->status->value,
            'status_label' => $r->status->label(),
            'created_at' => $r->created_at->toIso8601String(),
            'expires_at' => $r->expires_at?->toIso8601String(),
        ];
    }

    private static function photos(ServiceRequest $r): array
    {
        return $r->attachments->map(fn (ServiceRequestAttachment $a) => route('requests.attachment', $a->id))->values()->all();
    }

    /** El cliente ve todo lo suyo, incluidas las ofertas (sin datos de contacto del profesional hasta confirmar). */
    public static function forClient(ServiceRequest $r): array
    {
        return self::base($r) + [
            'location' => ['lat' => $r->lat, 'lng' => $r->lng, 'label' => $r->address_label],
            'radius_km' => $r->radius_km,
            'photos' => self::photos($r),
            'can_cancel' => $r->status->isCancellableByClient(),
            'can_select' => $r->status->isOpen(),
            'offers' => $r->offers
                ->whereIn('status', [OfferStatus::Pending, OfferStatus::Selected])
                ->sortBy(fn (ServiceOffer $o) => [$o->status === OfferStatus::Selected ? 0 : 1, (float) $o->amount])
                ->map(fn (ServiceOffer $o) => [
                    'id' => $o->id,
                    'amount' => (string) $o->amount,
                    'message' => $o->message,
                    'status' => $o->status->value,
                    'accepts_budget' => \Brick\Math\BigDecimal::of((string) $o->amount)->isEqualTo((string) $r->budget),
                    'professional' => [
                        'id' => $o->professional->id,
                        'name' => $o->professional->user->name,
                        'headline' => $o->professional->headline,
                        'photo_url' => $o->professional->photoUrl(),
                        'verified' => $o->professional->verified_at !== null,
                        'years_experience' => $o->professional->years_experience,
                        'specialties' => $o->professional->specialties->pluck('name')->take(3)->values(),
                    ],
                ])->values(),
        ];
    }

    /**
     * El profesional ve la ubicación APROXIMADA, una distancia redondeada y
     * solo el nombre de pila del cliente. Nunca la dirección ni el contacto.
     */
    public static function forProfessional(ServiceRequest $r, ?ServiceOffer $myOffer, bool $withDetails): array
    {
        $data = self::base($r) + [
            'client_first_name' => strtok((string) $r->client?->name, ' ') ?: 'Cliente',
            'distance_km' => isset($r->distance_km) ? GeoService::displayDistance((float) $r->distance_km) : null,
            'my_offer' => $myOffer ? [
                'amount' => (string) $myOffer->amount,
                'message' => $myOffer->message,
                'status' => $myOffer->status->value,
                'status_label' => $myOffer->status->label(),
            ] : null,
        ];

        if ($withDetails) {
            $data['approx_location'] = GeoService::approximate($r->lat, $r->lng);
            $data['photos'] = self::photos($r);
        } else {
            unset($data['description']);
            $data['excerpt'] = mb_strimwidth($r->description, 0, 140, '…');
        }

        return $data;
    }
}
