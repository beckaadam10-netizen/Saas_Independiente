<?php

namespace App\Http\Requests\Client;

use App\Models\PlatformSetting;
use App\Services\GeoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isClient();
    }

    protected function prepareForValidation(): void
    {
        if (is_string($b = $this->input('budget'))) {
            $this->merge(['budget' => str_replace(',', '.', trim($b))]);
        }
    }

    public function rules(): array
    {
        $maxRadius = PlatformSetting::get('request_max_radius_km');
        $maxPhotos = PlatformSetting::get('request_max_attachments');

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            // La especialidad (opcional) debe estar activa y pertenecer a la categoría o a una subcategoría suya.
            'specialty_id' => ['nullable', 'integer', Rule::exists('specialties', 'id')->where('is_active', true)
                ->whereIn('category_id', \App\Models\Category::where('id', $this->integer('category_id'))->orWhere('parent_id', $this->integer('category_id'))->pluck('id')->all() ?: [0])],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'min:15', 'max:3000'],
            'budget' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'needed_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            ...GeoService::coordinateRules(),
            'address_label' => ['nullable', 'string', 'max:160'],
            'radius_km' => ['required', 'integer', 'min:1', "max:$maxRadius"],
            'photos' => ['nullable', 'array', "max:$maxPhotos"],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ];
    }

    public function messages(): array
    {
        return [
            'budget.regex' => 'Escribe un presupuesto válido en Bs (ej. 80 o 80.50).',
            'budget.not_regex' => 'El presupuesto debe ser mayor a cero.',
            'lat.between' => 'La ubicación debe estar dentro de Bolivia.',
            'lng.between' => 'La ubicación debe estar dentro de Bolivia.',
            'lat.required' => 'Marca en el mapa dónde necesitas el servicio.',
        ];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'categoría', 'specialty_id' => 'especialidad', 'title' => 'título', 'description' => 'descripción',
            'budget' => 'presupuesto', 'needed_on' => 'fecha requerida', 'radius_km' => 'radio de búsqueda', 'photos' => 'fotos', 'photos.*' => 'foto',
        ];
    }
}
