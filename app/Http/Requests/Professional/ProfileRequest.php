<?php

namespace App\Http\Requests\Professional;

use Illuminate\Foundation\Http\FormRequest;

class ProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isProfessional();
    }

    public function rules(): array
    {
        return [
            'headline' => ['required', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:3000'],
            'years_experience' => ['required', 'integer', 'min:0', 'max:70'],
            'city' => ['required', 'string', 'max:80'],
            'is_available' => ['required', 'boolean'],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9 ]{7,20}$/'],
        ];
    }

    public function attributes(): array
    {
        return [
            'headline' => 'título profesional', 'bio' => 'descripción', 'years_experience' => 'años de experiencia',
            'city' => 'ciudad', 'is_available' => 'disponibilidad', 'phone' => 'teléfono',
        ];
    }
}
