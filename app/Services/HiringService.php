<?php

namespace App\Services;

use App\Enums\HiringStatus;
use App\Enums\OfferStatus;
use App\Enums\RequestStatus;
use App\Enums\WalletTransactionType;
use App\Models\PlatformSetting;
use App\Models\PricingRule;
use App\Models\ProfessionalProfile;
use App\Models\ServiceHiring;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Confirmación y ciclo de vida de una contratación.
 * El ÚNICO cobro del flujo ocurre en confirm(): todo o nada, una sola vez.
 */
class HiringService
{
    public function __construct(private WalletService $wallets, private AuditLogger $audit) {}

    /**
     * El profesional elegido confirma. En una transacción: bloquea la solicitud,
     * descuenta los créditos de la tarifa vigente (InsufficientCreditsException
     * revierte todo), crea la contratación y cierra las demás ofertas.
     */
    public function confirm(ProfessionalProfile $profile, ServiceRequest $request): ServiceHiring
    {
        return DB::transaction(function () use ($profile, $request) {
            $request = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            // Idempotente: si ya está confirmada por este profesional, se devuelve la misma contratación.
            if ($existing = ServiceHiring::where('service_request_id', $request->id)->first()) {
                abort_unless($existing->professional_profile_id === $profile->id, 404);

                return $existing;
            }

            $offer = $request->selected_offer_id ? ServiceOffer::whereKey($request->selected_offer_id)->lockForUpdate()->first() : null;
            abort_unless($offer && $offer->professional_profile_id === $profile->id, 404);

            if ($request->status !== RequestStatus::AwaitingProfessionalConfirmation || $offer->status !== OfferStatus::Selected) {
                throw ValidationException::withMessages(['hiring' => 'Esta selección ya no está disponible para confirmar.']);
            }

            $credits = PricingRule::creditsFor(PricingRule::HIRING_CONFIRMED);
            $charge = $this->wallets->debit(
                $profile->user,
                $credits,
                WalletTransactionType::HiringCharge,
                "Contratación confirmada: {$request->title}",
                "hiring:request:{$request->id}",
                $request,
            );

            $hiring = ServiceHiring::forceCreate([
                'service_request_id' => $request->id,
                'service_offer_id' => $offer->id,
                'client_id' => $request->client_id,
                'professional_profile_id' => $profile->id,
                'agreed_amount' => $offer->amount,
                'credits_charged' => $credits,
                'wallet_transaction_id' => $charge->id,
                'status' => HiringStatus::Confirmed,
                'confirmed_at' => now(),
            ]);

            $request->offers()->whereKeyNot($offer->id)->where('status', OfferStatus::Pending->value)->update(['status' => OfferStatus::Rejected->value]);
            $request->status = RequestStatus::Confirmed;
            $request->confirmation_due_at = null;
            $request->save();

            Notifier::send($request->client, 'Contratación confirmada', "El profesional confirmó: {$request->title}. Ya puedes ver su contacto.", route('client.requests.show', $request->id, false));
            $this->audit->record('hiring.confirmed', $hiring, null, ['request_id' => $request->id, 'credits' => $credits, 'agreed_amount' => (string) $offer->amount]);

            return $hiring;
        });
    }

    /** El profesional elegido rechaza: no se cobra y la solicitud vuelve a recibir ofertas. */
    public function decline(ProfessionalProfile $profile, ServiceRequest $request, string $reason = 'Rechazada por el profesional'): void
    {
        DB::transaction(function () use ($profile, $request, $reason) {
            $request = ServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $offer = $request->selected_offer_id ? ServiceOffer::whereKey($request->selected_offer_id)->lockForUpdate()->first() : null;
            abort_unless($offer && $offer->professional_profile_id === $profile->id, 404);

            if ($request->status !== RequestStatus::AwaitingProfessionalConfirmation) {
                throw ValidationException::withMessages(['hiring' => 'Esta selección ya no se puede rechazar.']);
            }
            $this->reopen($request, $offer, $reason);
        });
    }

    /** Selecciones sin respuesta dentro del plazo: se reabren sin cobrar. */
    public function releaseOverdueSelections(): int
    {
        $count = 0;
        ServiceRequest::where('status', RequestStatus::AwaitingProfessionalConfirmation->value)
            ->where('confirmation_due_at', '<=', now())
            ->pluck('id')
            ->each(function (int $id) use (&$count) {
                DB::transaction(function () use ($id, &$count) {
                    $request = ServiceRequest::whereKey($id)->lockForUpdate()->first();
                    if (! $request || $request->status !== RequestStatus::AwaitingProfessionalConfirmation || $request->confirmation_due_at?->isFuture()) {
                        return;
                    }
                    $offer = ServiceOffer::whereKey($request->selected_offer_id)->lockForUpdate()->first();
                    $this->reopen($request, $offer, 'Sin respuesta del profesional en el plazo');
                    $count++;
                });
            });

        return $count;
    }

    private function reopen(ServiceRequest $request, ?ServiceOffer $offer, string $reason): void
    {
        if ($offer) {
            $offer->status = OfferStatus::Withdrawn;
            $offer->save();
        }
        $request->selected_offer_id = null;
        $request->confirmation_due_at = null;
        $request->status = RequestStatus::ReceivingOffers;
        $request->save();
        Notifier::send($request->client, 'Elige otra oferta', "El profesional no tomó el trabajo: {$request->title}. Puedes elegir otra oferta.", route('client.requests.show', $request->id, false));
        $this->audit->record('hiring.selection_released', $request, null, ['offer_id' => $offer?->id, 'reason' => $reason]);
    }

    public function start(ServiceHiring $hiring, User $actor): void
    {
        $this->transition($hiring, $actor, onlyProfessional: true, from: [HiringStatus::Confirmed], to: HiringStatus::InProgress);
    }

    public function complete(ServiceHiring $hiring, User $actor): void
    {
        $this->transition($hiring, $actor, onlyProfessional: false, from: [HiringStatus::Confirmed, HiringStatus::InProgress], to: HiringStatus::Completed);

        // Invita a ambas partes a calificarse (estrellas y comentario opcional).
        $hiring->loadMissing(['request', 'client', 'professional.user']);
        $title = $hiring->request->title;
        Notifier::send($hiring->client, 'Califica al profesional', "El trabajo «{$title}» terminó. Cuéntanos cómo te fue.", route('client.requests.show', $hiring->service_request_id, false));
        Notifier::send($hiring->professional->user, 'Califica al cliente', "El trabajo «{$title}» terminó. Califica tu experiencia con el cliente.", route('professional.hirings', [], false));
    }

    /**
     * Cancela una contratación confirmada. Los créditos se devuelven según la
     * política configurada (por defecto, solo mediante reclamo revisado).
     */
    public function cancel(ServiceHiring $hiring, User $actor, string $reason): void
    {
        DB::transaction(function () use ($hiring, $actor, $reason) {
            $hiring = ServiceHiring::whereKey($hiring->id)->lockForUpdate()->firstOrFail();
            abort_unless($hiring->involves($actor), 404);
            if (! $hiring->status->isActive()) {
                throw ValidationException::withMessages(['hiring' => 'Esta contratación ya no se puede cancelar.']);
            }

            $hiring->forceFill([
                'status' => HiringStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $actor->id,
                'cancellation_reason' => mb_substr($reason, 0, 500),
            ])->save();
            $hiring->request->forceFill(['status' => RequestStatus::Cancelled, 'cancelled_at' => now()])->save();

            $policy = PlatformSetting::get('hiring_refund_policy');
            $cancelledByClient = $actor->id === $hiring->client_id;
            $withinWindow = $hiring->confirmed_at->copy()->addHours(PlatformSetting::get('hiring_auto_refund_hours'))->isFuture();
            $refunded = false;
            if ($policy === 'auto_if_client_cancels' && $cancelledByClient && $withinWindow) {
                $this->wallets->refund($hiring->charge, "Cancelación del cliente: {$reason}");
                $refunded = true;
            }

            $this->audit->record('hiring.cancelled', $hiring, null, ['by' => $cancelledByClient ? 'client' : 'professional', 'reason' => $reason, 'policy' => $policy, 'refunded' => $refunded]);
        });
    }

    /** @param list<HiringStatus> $from */
    private function transition(ServiceHiring $hiring, User $actor, bool $onlyProfessional, array $from, HiringStatus $to): void
    {
        DB::transaction(function () use ($hiring, $actor, $onlyProfessional, $from, $to) {
            $hiring = ServiceHiring::whereKey($hiring->id)->lockForUpdate()->firstOrFail();
            $isPro = $hiring->professional->user_id === $actor->id;
            abort_unless($isPro || (! $onlyProfessional && $hiring->client_id === $actor->id), 404);

            if ($hiring->status === $to) {
                return;
            }
            if (! in_array($hiring->status, $from, true)) {
                throw ValidationException::withMessages(['hiring' => 'Acción no disponible en el estado actual.']);
            }

            $hiring->forceFill(['status' => $to, $to === HiringStatus::InProgress ? 'started_at' : 'completed_at' => now()])->save();
            $hiring->request->forceFill(['status' => $to->requestStatus()])->save();
        });
    }
}
