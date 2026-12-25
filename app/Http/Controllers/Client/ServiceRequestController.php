<?php

namespace App\Http\Controllers\Client;

use App\Enums\OfferStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\StoreServiceRequest;
use App\Models\PlatformSetting;
use App\Models\ServiceOffer;
use App\Models\ServiceRequest;
use App\Services\CatalogService;
use App\Services\ServiceRequestService;
use App\Support\RequestPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Solicitudes del cliente. Todo se acota a client_id = usuario autenticado (404 si es ajena). */
class ServiceRequestController extends Controller
{
    public function __construct(private ServiceRequestService $service) {}

    private function own(Request $request, int $id): ServiceRequest
    {
        return ServiceRequest::where('client_id', $request->user()->id)->findOrFail($id);
    }

    public function index(Request $request): Response
    {
        $requests = ServiceRequest::where('client_id', $request->user()->id)
            ->with('category:id,name')
            ->withCount(['offers' => fn ($q) => $q->whereIn('status', [OfferStatus::Pending->value, OfferStatus::Selected->value])])
            ->latest()->paginate(20);

        return Inertia::render('client/requests/Index', [
            'requests' => $requests->through(fn (ServiceRequest $r) => [
                'id' => $r->id, 'title' => $r->title, 'category' => $r->category->name, 'budget' => (string) $r->budget,
                'status' => $r->status->value, 'status_label' => $r->status->label(), 'offers_count' => $r->offers_count,
                'created_at' => $r->created_at->toIso8601String(),
            ]),
        ]);
    }

    public function create(Request $request, CatalogService $catalog): Response
    {
        $user = $request->user();

        return Inertia::render('client/requests/Create', [
            'categories' => $catalog->activeTree(),
            'specialties' => \App\Models\Specialty::selectable()->get(['specialties.id', 'specialties.category_id', 'specialties.name']),
            'categoryId' => $request->integer('category_id') ?: null,
            'location' => $user->location_lat !== null ? ['lat' => $user->location_lat, 'lng' => $user->location_lng, 'label' => $user->location_label] : null,
            'limits' => [
                'default_radius' => PlatformSetting::get('request_default_radius_km'),
                'max_radius' => PlatformSetting::get('request_max_radius_km'),
                'attachments' => PlatformSetting::get('request_max_attachments'),
            ],
        ]);
    }

    public function store(StoreServiceRequest $request): RedirectResponse
    {
        $created = $this->service->create($request->user(), $request->safe()->except('photos'), $request->file('photos', []));

        return to_route('client.requests.show', $created->id)->with('success', 'Solicitud publicada. Te avisaremos cuando lleguen ofertas.');
    }

    public function show(Request $request, int $id): Response
    {
        $serviceRequest = $this->own($request, $id)->load(['category', 'specialty', 'attachments', 'offers.professional.user', 'offers.professional.specialties']);

        return Inertia::render('client/requests/Show', [
            'request' => RequestPresenter::forClient($serviceRequest),
        ]);
    }

    public function select(Request $request, int $id, int $offer): RedirectResponse
    {
        $serviceRequest = $this->own($request, $id);
        $this->service->selectOffer($serviceRequest, ServiceOffer::where('service_request_id', $serviceRequest->id)->findOrFail($offer));

        return back()->with('success', 'Elegiste una oferta. Ahora el profesional debe confirmar que realizará el trabajo.');
    }

    public function cancel(Request $request, int $id): RedirectResponse
    {
        $this->service->cancel($this->own($request, $id));

        return back()->with('success', 'Solicitud cancelada.');
    }
}
