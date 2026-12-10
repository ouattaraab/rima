<?php

namespace App\Domain\Maintenance\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGarageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'type' => 'required|in:interne,externe',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'contact_person' => 'nullable|string|max:255',
            'specialties' => 'nullable|array',
            'specialties.*' => 'string|in:mecanique,carrosserie,electrique,pneus,climatisation,diagnostic',
            'notes' => 'nullable|string|max:1000',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom du garage est obligatoire.',
            'type.required' => 'Le type de garage est obligatoire.',
            'type.in' => 'Le type doit etre interne ou externe.',
        ];
    }
}
