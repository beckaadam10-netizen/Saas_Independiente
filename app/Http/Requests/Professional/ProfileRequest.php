<?php

namespace App\Http\Requests\Professional;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isProfessional();
    }

    public function rules(): array
    {
        // El título profesional se elige entre las categorías del catálogo; el tope sale de la modalidad (gratuita o Premium).
        $limit = $this->user()->professionalProfile()->firstOrCreate([])->specialtiesLimit();

        return [
            'category_ids' => ['required', 'array', 'min:1', "max:$limit"],
            'category_ids.*' => ['integer', 'distinct', Rule::exists('categories', 'id')->whereNull('parent_id')->where('is_active', true)],
            'bio' => ['nullable', 'string', 'max:3000'],
            'years_experience' => ['required', 'integer', 'min:0', 'max:70'],
            'city' => ['required', 'string', 'max:80'],
            'is_available' => ['required', 'boolean'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{7,20}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_ids.required' => 'Elige al menos una categoría.',
            'category_ids.min' => 'Elige al menos una categoría.',
            'category_ids.max' => 'Puedes elegir hasta :max categorías.',
            'category_ids.*.exists' => 'Alguna categoría elegida no está disponible.',
        ];
    }

    public function attributes(): array
    {
        return [
            'category_ids' => 'título profesional', 'bio' => 'descripción', 'years_experience' => 'años de experiencia',
            'city' => 'ciudad', 'is_available' => 'disponibilidad', 'phone' => 'teléfono',
        ];
    }
}
