<?php

namespace App\Http\Controllers\Professional;

use App\Http\Controllers\Controller;
use App\Http\Requests\Professional\ProfileRequest;
use App\Models\ProfessionalExperience;
use App\Models\ProfessionalProfile;
use App\Models\PlatformSetting;
use App\Services\CatalogService;
use App\Support\ProfilePresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/** Edición del propio perfil profesional. Todo se acota al perfil del usuario autenticado. */
class ProfileController extends Controller
{
    private function profile(Request $request): ProfessionalProfile
    {
        return $request->user()->professionalProfile()->firstOrCreate([]);
    }

    public function edit(Request $request, CatalogService $catalog): Response
    {
        $profile = $this->profile($request)->load(['experiences', 'certifications', 'portfolio', 'specialties']);

        return Inertia::render('professional/Profile', [
            'specialtyOptions' => $catalog->selectableSpecialties(),
            'selectedSpecialties' => $profile->specialties->pluck('id'),
            'profile' => ProfilePresenter::owner($profile),
            'verificationNote' => $profile->verification_note,
            'phone' => $request->user()->phone,
            'limits' => [
                'portfolio' => $profile->portfolioLimit(),
                'certifications' => PlatformSetting::get('certifications_max_items'),
                'specialties' => $profile->specialtiesLimit(),
            ],
            'experienceTypes' => ProfessionalExperience::TYPES,
        ]);
    }

    public function update(ProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $data) {
            $this->profile($request)->update($data);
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
