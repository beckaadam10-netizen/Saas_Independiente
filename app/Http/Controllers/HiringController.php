<?php

namespace App\Http\Controllers;

use App\Models\ServiceHiring;
use App\Services\HiringService;
use App\Support\RequestPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Contrataciones confirmadas. Cada acción verifica que el usuario sea parte (404 si no). */
class HiringController extends Controller
{
    public function __construct(private HiringService $hirings) {}

    private function find(Request $request, int $id): ServiceHiring
    {
        $hiring = ServiceHiring::with('professional')->findOrFail($id);
        abort_unless($hiring->involves($request->user()), 404);

        return $hiring;
    }

    public function professionalIndex(Request $request): Response
    {
        $profile = $request->user()->professionalProfile()->firstOrCreate([]);
        $hirings = ServiceHiring::where('professional_profile_id', $profile->id)
            ->with(['request.category', 'client:id,name,phone'])
            ->latest('confirmed_at')->paginate(20);

        return Inertia::render('professional/Hirings', [
            'hirings' => $hirings->through(fn (ServiceHiring $h) => RequestPresenter::hiringForProfessional($h)),
        ]);
    }

    public function start(Request $request, int $id): RedirectResponse
    {
        $this->hirings->start($this->find($request, $id), $request->user());

        return back()->with('success', 'Trabajo marcado como en curso.');
    }

    public function complete(Request $request, int $id): RedirectResponse
    {
        $this->hirings->complete($this->find($request, $id), $request->user());

        return back()->with('success', 'Trabajo marcado como completado.');
    }

    public function cancel(Request $request, int $id): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']], [], ['reason' => 'motivo'])['reason'];
        $this->hirings->cancel($this->find($request, $id), $request->user(), $reason);

        return back()->with('success', 'Contratación cancelada.');
    }
}
