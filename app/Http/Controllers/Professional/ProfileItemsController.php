<?php

namespace App\Http\Controllers\Professional;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use App\Models\ProfessionalCertification;
use App\Models\ProfessionalExperience;
use App\Models\ProfessionalProfile;
use App\Models\Specialty;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Experiencia/formación, certificaciones y portafolio del propio perfil.
 * Cada elemento se busca DENTRO del perfil del usuario autenticado
 * ($profile->relacion()->findOrFail): un id ajeno da 404 (protección IDOR).
 */
class ProfileItemsController extends Controller
{
    private function profile(Request $request): ProfessionalProfile
    {
        return $request->user()->professionalProfile()->firstOrCreate([]);
    }

    // ----- Experiencia y formación -----

    private function experienceRules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(ProfessionalExperience::TYPES))],
            'title' => ['required', 'string', 'max:150'],
            'organization' => ['nullable', 'string', 'max:150'],
            'started_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'ended_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:started_on', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function storeExperience(Request $request): RedirectResponse
    {
        $this->profile($request)->experiences()->create($request->validate($this->experienceRules()));

        return back()->with('success', 'Agregado a tu perfil.');
    }

    public function updateExperience(Request $request, int $experience): RedirectResponse
    {
        $item = $this->profile($request)->experiences()->findOrFail($experience);
        $item->update($request->validate($this->experienceRules()));

        return back()->with('success', 'Actualizado.');
    }

    public function destroyExperience(Request $request, int $experience): RedirectResponse
    {
        $this->profile($request)->experiences()->findOrFail($experience)->delete();

        return back()->with('success', 'Eliminado.');
    }

    // ----- Certificaciones -----

    public function storeCertification(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'issuer' => ['nullable', 'string', 'max:150'],
            'issued_on' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:8192'],
        ], [], ['title' => 'título', 'issuer' => 'institución', 'issued_on' => 'fecha', 'file' => 'archivo']);

        if ($profile->certifications()->count() >= PlatformSetting::get('certifications_max_items')) {
            return back()->with('error', 'Alcanzaste el máximo de certificaciones.');
        }

        $cert = new ProfessionalCertification($data);
        if ($request->hasFile('file')) {
            // Disco privado: el archivo solo lo ven el dueño y administración.
            $cert->file_path = $request->file('file')->store("certifications/{$profile->id}", 'local');
        }
        $profile->certifications()->save($cert);

        return back()->with('success', 'Certificación agregada. La insignia de verificada la otorga administración tras revisarla.');
    }

    public function destroyCertification(Request $request, int $certification): RedirectResponse
    {
        $cert = $this->profile($request)->certifications()->findOrFail($certification);
        $path = $cert->file_path;
        $cert->delete();
        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return back()->with('success', 'Certificación eliminada.');
    }

    /** Descarga del archivo: solo el dueño o un administrador. */
    public function certificationFile(Request $request, ProfessionalCertification $certification): StreamedResponse
    {
        $user = $request->user();
        $owns = $certification->profile->user_id === $user->id;
        abort_unless(($owns || $user->isAdmin()) && $certification->file_path, 404);

        return Storage::disk('local')->download($certification->file_path);
    }

    // ----- Especialidades -----

    /**
     * Reemplaza las especialidades del profesional. Las nuevas deben estar activas;
     * las que ya tenía se conservan aunque administración las haya desactivado.
     */
    public function syncSpecialties(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);
        $current = $profile->specialties()->pluck('specialties.id')->all();
        $limit = $profile->specialtiesLimit();

        $ids = collect($request->validate([
            'specialty_ids' => ['present', 'array', "max:$limit"],
            'specialty_ids.*' => ['integer', 'distinct'],
        ], ['specialty_ids.max' => "Puedes elegir hasta $limit especialidades."])['specialty_ids'])->map(fn ($id) => (int) $id)->unique();

        $new = $ids->diff($current);
        if ($new->isNotEmpty() && Specialty::selectable()->whereIn('specialties.id', $new)->count() !== $new->count()) {
            return back()->withErrors(['specialty_ids' => 'Alguna especialidad elegida no está disponible.']);
        }

        $profile->specialties()->sync($ids->all());

        return back()->with('success', 'Especialidades actualizadas.');
    }

    // ----- Portafolio -----

    public function storePortfolio(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144', 'dimensions:min_width=300,min_height=300'],
        ], [], ['title' => 'título', 'description' => 'descripción', 'image' => 'imagen']);

        // El límite se verifica con bloqueo para que dos envíos simultáneos no lo superen.
        $created = DB::transaction(function () use ($profile, $data, $request) {
            ProfessionalProfile::whereKey($profile->id)->lockForUpdate()->first();
            if ($profile->portfolio()->count() >= $profile->portfolioLimit()) {
                return false;
            }
            $item = $profile->portfolio()->make(['title' => $data['title'], 'description' => $data['description'] ?? null]);
            $item->image_path = $request->file('image')->store("portfolio/{$profile->id}", 'public');
            $item->save();

            return true;
        });

        return $created
            ? back()->with('success', 'Trabajo agregado al portafolio.')
            : back()->with('error', "Tu portafolio admite hasta {$profile->portfolioLimit()} fotos.");
    }

    public function destroyPortfolio(Request $request, int $item): RedirectResponse
    {
        $entry = $this->profile($request)->portfolio()->findOrFail($item);
        Storage::disk('public')->delete($entry->image_path);
        $entry->delete();

        return back()->with('success', 'Trabajo eliminado del portafolio.');
    }
}
