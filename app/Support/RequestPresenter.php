<?php

namespace App\Support;

use App\Enums\HiringStatus;
use App\Enums\OfferStatus;
use App\Enums\RequestStatus;
use App\Models\ProfessionalProfile;
use App\Models\ServiceHiring;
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
            'confirmation_due_at' => $r->confirmation_due_at?->toIso8601String(),
            'hiring' => $r->hiring ? self::hiringForClient($r->hiring) : null,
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
    public static function forProfessional(ServiceRequest $r, ?ServiceOffer $myOffer, bool $withDetails, ?ProfessionalProfile $profile = null): array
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
            $data['selected_for_me'] = $myOffer !== null && $r->selected_offer_id === $myOffer->id && $r->status === RequestStatus::AwaitingProfessionalConfirmation;
            $data['confirmation_due_at'] = $data['selected_for_me'] ? $r->confirmation_due_at?->toIso8601String() : null;
            // Solo con una contratación confirmada CON ESTE profesional se revelan contacto y dirección exacta.
            $hiring = $r->hiring;
            $data['hiring'] = ($hiring && $profile && $hiring->professional_profile_id === $profile->id) ? self::hiringForProfessional($hiring) : null;
        } else {
            unset($data['description']);
            $data['excerpt'] = mb_strimwidth($r->description, 0, 140, '…');
        }

        return $data;
    }

    private static function hiringBase(ServiceHiring $h, int $viewerId): array
    {
        $reviewed = \App\Models\Review::where('service_hiring_id', $h->id)->where('reviewer_id', $viewerId)->exists();
        $complaint = \App\Models\Complaint::where('service_hiring_id', $h->id)->where('complainant_id', $viewerId)->latest('id')->first();

        return [
            'can_review' => $h->status === HiringStatus::Completed && ! $reviewed,
            'reviewed' => $reviewed,
            'complaint' => $complaint ? ['status' => $complaint->status, 'status_label' => \App\Models\Complaint::STATUS_LABELS[$complaint->status], 'resolution' => $complaint->resolution] : null,
            'can_complain' => ! $complaint || $complaint->status !== 'open',
            'complaint_types' => \App\Models\Complaint::TYPES,
            'id' => $h->id,
            'status' => $h->status->value,
            'status_label' => $h->status->label(),
            'agreed_amount' => (string) $h->agreed_amount,
            'confirmed_at' => $h->confirmed_at->toIso8601String(),
            'cancellation_reason' => $h->cancellation_reason,
            'can_start' => $h->status === HiringStatus::Confirmed,
            'can_complete' => $h->status->isActive(),
            'can_cancel' => $h->status->isActive(),
        ];
    }

    /** El cliente ve el contacto del profesional una vez confirmada la contratación. */
    public static function hiringForClient(ServiceHiring $h): array
    {
        $h->loadMissing('professional.user');

        return array_merge(self::hiringBase($h, $h->client_id), [
            'can_start' => false, // iniciar el trabajo es solo del profesional
            'contact' => ['name' => $h->professional->user->name, 'phone' => $h->professional->user->phone, 'profile_id' => $h->professional->id],
        ]);
    }

    /** El profesional ve nombre completo, teléfono, dirección y ubicación EXACTA del cliente. */
    public static function hiringForProfessional(ServiceHiring $h): array
    {
        $h->loadMissing(['client', 'request.category', 'professional']);

        return self::hiringBase($h, $h->professional->user_id) + [
            'credits_charged' => $h->credits_charged,
            'request' => ['id' => $h->request->id, 'title' => $h->request->title, 'category' => $h->request->category?->name],
            'contact' => [
                'name' => $h->client->name,
                'phone' => $h->client->phone,
                'address' => $h->request->address_label,
                'location' => ['lat' => $h->request->lat, 'lng' => $h->request->lng],
            ],
        ];
    }
}