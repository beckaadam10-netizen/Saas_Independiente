<?php

namespace App\Http\Controllers\Professional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Professional\ProfileRequest;
use App\Models\Category;
use App\Models\ProfessionalProfile;
use App\Models\Specialty;
use App\Support\ProfilePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/** Edición del propio perfil profesional. Todo se acota al perfil del usuario autenticado. */
class ProfileController extends Controller
{
    private function profile(Request $request): ProfessionalProfile
    {
        return $request->user()->professionalProfile()->firstOrCreate([]);
    }

    public function edit(Request $request): Response
    {
        $profile = $this->profile($request)->load(['portfolio', 'specialties.category']);

        return Inertia::render('professional/Profile', [
            'categoryOptions' => Category::whereNull('parent_id')->active()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'icon']),
            // Las categorías elegidas se deducen de sus especialidades (categoría raíz de cada una).
            'selectedCategories' => $profile->specialties->map(fn (Specialty $s) => $s->category->parent_id ?? $s->category_id)->unique()->values(),
            'profile' => ProfilePresenter::owner($profile),
            'verificationNote' => $profile->verification_note,
            'phone' => $request->user()->phone,
            'limits' => [
                'portfolio' => $profile->portfolioLimit(),
                'categories' => $profile->specialtiesLimit(),
            ],
        ]);
    }

    /**
     * Guarda los datos básicos. El título profesional son las categorías elegidas:
     * se guardan como texto (headline) y como especialidades, que es lo que usa
     * el emparejamiento con solicitudes.
     */
    public function update(ProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $categories = Category::whereIn('id', $data['category_ids'])->orderBy('sort_order')->orderBy('name')->get(['id', 'name']);
        $specialtyIds = Specialty::selectable()
            ->whereHas('category', fn ($q) => $q->whereIn('id', $categories->pluck('id'))->orWhereIn('parent_id', $categories->pluck('id')))
            ->pluck('specialties.id');

        DB::transaction(function () use ($request, $data, $categories, $specialtyIds) {
            $profile = $this->profile($request);
            $profile->update([
                'headline' => Str::limit($categories->pluck('name')->join(' · '), 117),
                'bio' => $data['bio'] ?? null,
                'years_experience' => $data['years_experience'],
                'city' => $data['city'],
                'is_available' => $data['is_available'],
            ]);
            $profile->specialties()->sync($specialtyIds->all());
            $request->user()->update(['phone' => $data['phone'] ?? null]);
        });

        return back()->with('success', 'Perfil actualizado.');
    }

    public function updatePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:min_width=200,min_height=200'],
        ], [], ['photo' => 'fotografía']);

        $profile = $this->profile($request);
        $old = $profile->photo_path;
        $profile->photo_path = $request->file('photo')->store("profiles/{$profile->id}", 'public');
        $profile->save();
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        return back()->with('success', 'Fotografía actualizada.');
    }

    /** Solicita la verificación (gratuita). Administración revisa perfil y certificaciones. */
    public function requestVerification(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);
        if ($profile->verified_at || $profile->verification_requested_at) {
            return back()->with('error', 'Tu verificación ya está aprobada o en revisión.');
        }
        if (! $profile->headline || ! $profile->photo_path || ! $request->user()->phone) {
            return back()->with('error', 'Completa tu título, fotografía y teléfono antes de solicitar la verificación.');
        }
        $profile->forceFill(['verification_requested_at' => now(), 'verification_note' => null])->save();

        return back()->with('success', 'Solicitud de verificación enviada. Es gratuita: administración revisará tu perfil y certificaciones.');
    }

    /** Perfil público: sin teléfono ni correo (el contacto se habilita al confirmar una contratación). */
    public function show(ProfessionalProfile $profile): Response
    {
        $profile->loadMissing('user');
        abort_unless($profile->user->isProfessional() && ! $profile->user->isSuspended(), 404);

        return Inertia::render('professionals/Show', [
            'profile' => ProfilePresenter::public($profile->load(['experiences', 'certifications', 'portfolio', 'specialties'])),
        ]);
    }
}
