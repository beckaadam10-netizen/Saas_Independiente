<?php

namespace App\Services;

use App\Enums\OfferStatus;
use App\Enums\RequestStatus;
use App\Models\PlatformSetting;
use App\Models\ProfessionalProfile;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de solicitudes y ofertas. Publicar, ver y ofertar NO consumen créditos.
 * Elegir una oferta tampoco cobra: el cobro ocurre al confirmar (Fase 6).
 */
class ServiceRequestService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  list<UploadedFile>  $photos
     */
    public function create(User $client, array $data, array $photos = []): ServiceRequest
    {
        $paths = [];

        try {
            return DB::transaction(function () use ($client, $data, $photos, &$paths) {
                $request = new ServiceRequest($data);
                $request->client()->associate($client);
                $request->status = RequestStatus::Published;
                $request->expires_at = now()->addHours(PlatformSetting::get('request_expiration_hours'));
                $request->save();

                foreach ($photos as $photo) {
                    $paths[] = $path = $photo->store("requests/{$request->id}", 'local');
                    $request->attachments()->forceCreate(['service_request_id' => $request->id, 'path' => $path]);
                }

                $id = $request->id;
                DB::afterCommit(fn () => \App\Jobs\NotifyMatchingProfessionals::dispatch($id));

                return $request;
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path) {
                \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
            }
            throw $e;
        }
    }

    /**
     * Solicitudes abiertas que un profesional puede ver: coinciden con sus
     * especialidades (o con la categoría de ellas) y alguna de sus zonas
     * alcanza el punto. Nunca las propias ni si el profesional no está disponible.
     */
    public function visibleTo(ProfessionalProfile $profile): Builder
    {
        $profile->loadMissing(['user', 'specialties.category']);
        $specialtyIds = $profile->specialties->pluck('id')->all();
        $categoryIds = $profile->specialties
            ->flatMap(fn ($s) => array_filter([$s->category_id, $s->category->parent_id]))
            ->unique()->values()->all();

        $query = ServiceRequest::query()->whereIn('service_requests.status', RequestStatus::open());

        if (! $profile->is_available || $profile->user->isSuspended() || ! $specialtyIds) {
            return $query->whereRaw('1 = 0');
        }

        $distance = GeoService::columnDistanceSql('service_requests.lat', 'service_requests.lng', 'a.lat', 'a.lng');

        return $query
            ->where('service_requests.client_id', '!=', $profile->user_id)
            ->where(fn (Builder $q) => $q
                ->whereIn('service_requests.specialty_id', $specialtyIds)
                ->orWhere(fn (Builder $q) => $q->whereNull('service_requests.specialty_id')->whereIn('service_requests.category_id', $categoryIds)))
            // La zona del profesional cubre el punto, o el punto está dentro del radio pedido por el cliente.
            ->whereExists(fn ($q) => $q->selectRaw(1)->from('service_areas as a')
                ->where('a.professional_profile_id', $profile->id)
                ->whereRaw("$distance <= GREATEST(a.radius_km, service_requests.radius_km)"))
            ->selectRaw("service_requests.*, (SELECT MIN($distance) FROM service_areas a WHERE a.professional_profile_id = ?) AS distance_km", [$profile->id]);
    }

    public function canSee(ProfessionalProfile $profile, ServiceRequest $request): bool
    {
        return $this->visibleTo($profile)->whereKey($request->id)->exists();
    }

    /** Crea o actualiza la oferta del profesional (una por solicitud). */
    public function submitOffer(ProfessionalProfile $profile, ServiceRequest $request, string $amount, ?string $message): ServiceOffer
    {
        return DB::transaction(function () use ($profile, $request, $amount, $message) {
            $request = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if (! $request->status->isOpen() || ! $this->canSee($profile, $request)) {
                throw ValidationException::withMessages(['amount' => 'Esta solicitud ya no recibe ofertas.']);
            }

            $offer = ServiceOffer::where('service_request_id', $request->id)
                ->where('professional_profile_id', $profile->id)
                ->lockForUpdate()
                ->first();

            if ($offer && ! in_array($offer->status, [OfferStatus::Pending, OfferStatus::Withdrawn], true)) {
                throw ValidationException::withMessages(['amount' => 'Ya no puedes modificar tu oferta en esta solicitud.']);
            }

            $offer ??= new ServiceOffer;
            $offer->service_request_id = $request->id;
            $offer->professional_profile_id = $profile->id;
            $offer->fill(['amount' => $amount, 'message' => $message]);
            $offer->status = OfferStatus::Pending;
            $offer->save();

            if ($request->status === RequestStatus::Published) {
                $request->status = RequestStatus::ReceivingOffers;
                $request->save();
            }
            Notifier::send($request->client, 'Nueva oferta', "Recibiste una oferta para: {$request->title}", route('client.requests.show', $request->id, false));

            return $offer;
        });
    }

    public function withdrawOffer(ServiceOffer $offer): void
    {
        DB::transaction(function () use ($offer) {
            $offer = ServiceOffer::whereKey($offer->id)->lockForUpdate()->firstOrFail();
            if ($offer->status !== OfferStatus::Pending) {
                throw ValidationException::withMessages(['offer' => 'Solo se puede retirar una oferta pendiente.']);
            }
            $offer->status = OfferStatus::Withdrawn;
            $offer->save();
        });
    }

    /** El cliente elige una oferta. Idempotente: elegir de nuevo la misma no cambia nada. */
    public function selectOffer(ServiceRequest $request, ServiceOffer $offer): void
    {
        DB::transaction(function () use ($request, $offer) {
            $request = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $offer = ServiceOffer::whereKey($offer->id)->lockForUpdate()->firstOrFail();

            if ($offer->service_request_id !== $request->id) {
                abort(404);
            }
            if ($request->selected_offer_id === $offer->id) {
                return;
            }
            if (! $request->status->isOpen() || $offer->status !== OfferStatus::Pending) {
                throw ValidationException::withMessages(['offer' => 'Esta oferta ya no se puede elegir.']);
            }

            $offer->status = OfferStatus::Selected;
            $offer->save();
            $request->selected_offer_id = $offer->id;
            $request->status = RequestStatus::AwaitingProfessionalConfirmation;
            $request->confirmation_due_at = now()->addHours(PlatformSetting::get('hiring_confirmation_hours'));
            $request->save();

            Notifier::send($offer->professional->user, '¡Te eligieron!', "Confirma si realizarás: {$request->title}", route('professional.requests.show', $request->id, false));
            $this->audit->record('request.offer_selected', $request, null, ['offer_id' => $offer->id, 'amount' => (string) $offer->amount]);
        });
    }

    public function cancel(ServiceRequest $request): void
    {
        DB::transaction(function () use ($request) {
            $request = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if (! $request->status->isCancellableByClient()) {
                throw ValidationException::withMessages(['request' => 'Esta solicitud ya no se puede cancelar.']);
            }
            $old = $request->status->value;
            $request->offers()->whereIn('status', [OfferStatus::Pending->value, OfferStatus::Selected->value])->update(['status' => OfferStatus::Rejected->value]);
            $request->status = RequestStatus::Cancelled;
            $request->cancelled_at = now();
            $request->save();
            $this->audit->record('request.cancelled', $request, ['status' => $old], ['status' => RequestStatus::Cancelled->value]);
        });
    }

    /** Vence solicitudes abiertas cuyo plazo pasó. Devuelve cuántas venció. */
    public function expireDue(): int
    {
        $count = 0;
        ServiceRequest::whereIn('status', RequestStatus::open())
            ->where('expires_at', '<=', now())
            ->pluck('id')
            ->each(function (int $id) use (&$count) {
                DB::transaction(function () use ($id, &$count) {
                    $request = ServiceRequest::whereKey($id)->lockForUpdate()->first();
                    if (! $request || ! $request->status->isOpen() || $request->expires_at->isFuture()) {
                        return;
                    }
                    $request->offers()->where('status', OfferStatus::Pending->value)->update(['status' => OfferStatus::Expired->value]);
                    $request->status = RequestStatus::Expired;
                    $request->save();
                    $count++;
                });
            });

        return $count;
    }
}
