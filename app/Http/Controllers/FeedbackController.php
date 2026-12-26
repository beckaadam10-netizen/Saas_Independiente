<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\ServiceHiring;
use App\Services\ComplaintService;
use App\Services\ReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Calificaciones y reclamos de las partes de una contratación (404 si no es parte). */
class FeedbackController extends Controller
{
    private function hiring(Request $request, int $id): ServiceHiring
    {
        $hiring = ServiceHiring::with('professional')->findOrFail($id);
        abort_unless($hiring->involves($request->user()), 404);

        return $hiring;
    }

    public function review(Request $request, int $id, ReviewService $reviews): RedirectResponse
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ], [], ['rating' => 'calificación', 'comment' => 'comentario']);

        $reviews->create($this->hiring($request, $id), $request->user(), (int) $data['rating'], $data['comment'] ?? null);

        return back()->with('success', '¡Gracias por tu calificación!');
    }

    public function complain(Request $request, int $id, ComplaintService $complaints): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Complaint::TYPES))],
            'description' => ['required', 'string', 'min:15', 'max:3000'],
        ], [], ['type' => 'tipo de reclamo', 'description' => 'descripción']);

        $complaints->open($this->hiring($request, $id), $request->user(), $data['type'], $data['description']);

        return back()->with('success', 'Recibimos tu reclamo. Administración lo revisará.');
    }
}
