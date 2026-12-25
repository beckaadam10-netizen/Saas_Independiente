<?php

namespace App\Http\Controllers\Professional;

use App\Http\Controllers\Controller;
use App\Models\ProfessionalProfile;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Services\ServiceRequestService;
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
            'ready' => $profile->is_available && $profile->specialties()->exists() && $profile->serviceAreas()->exists(),
        ]);
    }

    public function show(Request $request, int $id): Response
    {
        $profile = $this->profile($request);
        $serviceRequest = $this->service->visibleTo($profile)->whereKey($id)->with(['category', 'specialty', 'client:id,name', 'attachments'])->firstOrFail();
        $offer = ServiceOffer::where('professional_profile_id', $profile->id)->where('service_request_id', $id)->first();

        return Inertia::render('professional/requests/Show', [
            'request' => RequestPresenter::forProfessional($serviceRequest, $offer, withDetails: true),
        ]);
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
