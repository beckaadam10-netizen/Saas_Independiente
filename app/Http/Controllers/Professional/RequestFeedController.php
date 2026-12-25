<?php

namespace App\Http\Controllers\Professional;

use App\Http\Controllers\Controller;
use App\Models\ProfessionalProfile;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Exceptions\InsufficientCreditsException;
use App\Services\HiringService;
use App\Services\ServiceRequestService;
use App\Services\WalletService;
use App\Support\RequestPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Solicitudes que le llegan al profesional y sus ofertas. */
class RequestFeedController extends Controller
{
    public function __construct(private ServiceRequestService $service) {}

    private function profile(Request $request): ProfessionalProfile
    {
        return $request->user()->professionalProfile()->firstOrCreate([]);
    }

    public function index(Request $request): Response
    {
        $profile = $this->profile($request);
        $requests = $this->service->visibleTo($profile)
            ->with(['category:id,name', 'client:id,name'])
            ->orderByDesc('service_requests.created_at')
            ->paginate(20);
        $myOffers = ServiceOffer::where('professional_profile_id', $profile->id)->whereIn('service_request_id', $requests->pluck('id'))->get()->keyBy('service_request_id');

        return Inertia::render('professional/requests/Index', [
            'requests' => $requests->through(fn (ServiceRequest $r) => RequestPresenter::forProfessional($r, $myOffers->get($r->id), withDetails: false)),
            'selections' => ServiceRequest::where('status', \App\Enums\RequestStatus::AwaitingProfessionalConfirmation->value)
                ->whereHas('selectedOffer', fn ($q) => $q->where('professional_profile_id', $profile->id))
                ->get(['id', 'title', 'confirmation_due_at'])
                ->map(fn ($r) => ['id' => $r->id, 'title' => $r->title, 'confirmation_due_at' => $r->confirmation_due_at?->toIso8601String()]),
            'ready' => $profile->is_available && $profile->specialties()->exists() && $profile->serviceAreas()->exists(),
        ]);
    }

    public function show(Request $request, int $id, WalletService $wallets): Response
    {
        $profile = $this->profile($request);
        $offer = ServiceOffer::where('professional_profile_id', $profile->id)->where('service_request_id', $id)->first();

        // Visible si sigue abierta y le corresponde, o si ya ofertó en ella (aunque ya no esté abierta).
        $serviceRequest = $offer
            ? ServiceRequest::whereKey($id)->firstOrFail()
            : $this->service->visibleTo($profile)->whereKey($id)->firstOrFail();
        if ($offer) {
            $serviceRequest->distance_km = \App\Services\GeoService::distanceKm($serviceRequest->lat, $serviceRequest->lng, ...$this->nearestArea($profile, $serviceRequest));
        }
        $serviceRequest->load(['category', 'specialty', 'client:id,name,phone', 'attachments', 'hiring']);

        return Inertia::render('professional/requests/Show', [
            'request' => RequestPresenter::forProfessional($serviceRequest, $offer, withDetails: true, profile: $profile),
            'confirmation' => $serviceRequest->selected_offer_id && $offer && $serviceRequest->selected_offer_id === $offer->id ? [
                'credits' => \App\Models\PricingRule::current(\App\Models\PricingRule::HIRING_CONFIRMED)?->credits,
                'balance' => $wallets->walletFor($request->user())->balance,
            ] : null,
        ]);
    }

    /** @return array{0: float, 1: float} centro de la zona más cercana del profesional */
    private function nearestArea(ProfessionalProfile $profile, ServiceRequest $r): array
    {
        $area = $profile->serviceAreas->sortBy(fn ($a) => \App\Services\GeoService::distanceKm($r->lat, $r->lng, $a->lat, $a->lng))->first();

        return $area ? [$area->lat, $area->lng] : [$r->lat, $r->lng];
    }

    public function confirm(Request $request, int $id, HiringService $hirings): RedirectResponse
    {
        try {
            $hirings->confirm($this->profile($request), ServiceRequest::findOrFail($id));
        } catch (InsufficientCreditsException $e) {
            return back()->with('error', "No tienes créditos suficientes para confirmar: tienes {$e->balance} y se necesitan {$e->required}. Recarga y vuelve a intentarlo antes de que venza el plazo.");
        }

        return to_route('professional.hirings')->with('success', 'Contratación confirmada. Ya puedes ver los datos de contacto del cliente.');
    }

    public function decline(Request $request, int $id, HiringService $hirings): RedirectResponse
    {
        $hirings->decline($this->profile($request), ServiceRequest::findOrFail($id));

        return to_route('professional.requests.index')->with('success', 'Rechazaste la contratación. No se descontaron créditos.');
    }

    public function offer(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'message' => ['nullable', 'string', 'max:1000'],
        ], ['amount.regex' => 'Escribe un monto válido en Bs.', 'amount.not_regex' => 'El monto debe ser mayor a cero.'], ['amount' => 'monto', 'message' => 'mensaje']);

        // findOrFail sin filtro de visibilidad: el servicio decide si puede ofertar (y responde con un error claro).
        $serviceRequest = ServiceRequest::findOrFail($id);
        $profile = $this->profile($request);
        abort_unless($this->service->canSee($profile, $serviceRequest) || ServiceOffer::where('professional_profile_id', $profile->id)->where('service_request_id', $id)->exists(), 404);

        $this->service->submitOffer($profile, $serviceRequest, $data['amount'], $data['message'] ?? null);

        return back()->with('success', 'Oferta enviada. El cliente la verá junto a las demás.');
    }

    public function withdraw(Request $request, int $id): RedirectResponse
    {
        $offer = ServiceOffer::where('professional_profile_id', $this->profile($request)->id)->where('service_request_id', $id)->firstOrFail();
        $this->service->withdrawOffer($offer);

        return back()->with('success', 'Oferta retirada.');
    }
}
