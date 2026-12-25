<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Specialty;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Administración del catálogo. Cada cambio queda auditado; lo usado no se borra, se desactiva. */
class CatalogController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(): Response
    {
        $categories = Category::whereNull('parent_id')
            ->with(['children.specialties' => fn ($q) => $q->withCount('professionals'), 'specialties' => fn ($q) => $q->withCount('professionals')])
            ->orderBy('sort_order')->orderBy('name')
            ->get();

        return Inertia::render('admin/Catalog', ['categories' => $categories]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate($this->categoryRules());
        DB::transaction(function () use ($data) {
            $category = Category::create($data);
            $this->audit->record('category.created', $category, null, $category->auditSnapshot());
        });

        return back()->with('success', 'Categoría creada.');
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate($this->categoryRules($category));
        if (! empty($data['parent_id']) && $category->children()->exists()) {
            return back()->withErrors(['parent_id' => 'Esta categoría tiene subcategorías: no puede pasar a ser subcategoría (máximo dos niveles).']);
        }
        DB::transaction(function () use ($category, $data) {
            $old = $category->auditSnapshot();
            $category->update($data);
            $this->audit->record('category.updated', $category, $old, $category->auditSnapshot());
        });

        return back()->with('success', 'Categoría actualizada.');
    }

    public function destroyCategory(Category $category): RedirectResponse
    {
        if ($category->children()->exists() || $category->specialties()->exists()) {
            return back()->with('error', 'Tiene subcategorías o especialidades: desactívala en lugar de eliminarla.');
        }
        DB::transaction(function () use ($category) {
            $this->audit->record('category.deleted', $category, $category->auditSnapshot());
            $category->delete();
        });

        return back()->with('success', 'Categoría eliminada.');
    }

    public function storeSpecialty(Request $request): RedirectResponse
    {
        $data = $request->validate($this->specialtyRules($request));
        DB::transaction(function () use ($data) {
            $specialty = Specialty::create($data);
            $this->audit->record('specialty.created', $specialty, null, $specialty->auditSnapshot());
        });

        return back()->with('success', 'Especialidad creada.');
    }

    public function updateSpecialty(Request $request, Specialty $specialty): RedirectResponse
    {
        $data = $request->validate($this->specialtyRules($request, $specialty));
        DB::transaction(function () use ($specialty, $data) {
            $old = $specialty->auditSnapshot();
            $specialty->update($data);
            $this->audit->record('specialty.updated', $specialty, $old, $specialty->auditSnapshot());
        });

        return back()->with('success', 'Especialidad actualizada.');
    }

    public function destroySpecialty(Specialty $specialty): RedirectResponse
    {
        if ($specialty->professionals()->exists()) {
            return back()->with('error', 'Hay profesionales con esta especialidad: desactívala en lugar de eliminarla.');
        }
        DB::transaction(function () use ($specialty) {
            $this->audit->record('specialty.deleted', $specialty, $specialty->auditSnapshot());
            $specialty->delete();
        });

        return back()->with('success', 'Especialidad eliminada.');
    }

    private function categoryRules(?Category $current = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100',
                Rule::unique('categories', 'name')->where(fn ($q) => request('parent_id') ? $q->where('parent_id', request('parent_id')) : $q->whereNull('parent_id'))->ignore($current?->id)],
            // Solo dos niveles: el padre debe ser principal y no puede ser la misma categoría.
            'parent_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->whereNull('parent_id'), Rule::notIn([$current?->id])],
            'icon' => ['nullable', 'string', 'max:50', 'regex:/^[a-z0-9-]+$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    private function specialtyRules(Request $request, ?Specialty $current = null): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:120',
                Rule::unique('specialties', 'name')->where('category_id', $request->input('category_id'))->ignore($current?->id)],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
