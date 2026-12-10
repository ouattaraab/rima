<?php

namespace App\Domain\Incorporation\Requests\F08;

use Illuminate\Foundation\Http\FormRequest;

/**
 * F08 — Contrôle DBCG (CDC 3 vérifications : châssis + code équipement + n° immobilisation).
 */
class VerifyRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('registration.verify_dbcg') ?? false;
    }

    public function rules(): array
    {
        return [
            'chassis_match' => ['required', 'boolean'],
            'equipment_code_match' => ['required', 'boolean'],
            'immobilisation_number_match' => ['required', 'boolean'],
            // Notes obligatoires si au moins un rejet
            'chassis_discrepancy_notes' => [
                'nullable',
                'string',
                'max:1000',
                function ($attribute, $value, $fail) {
                    $allMatch = $this->boolean('chassis_match')
                        && $this->boolean('equipment_code_match')
                        && $this->boolean('immobilisation_number_match');
                    if (!$allMatch && empty($value)) {
                        $fail('Précisez le motif du rejet (CT-F08-04).');
                    }
                },
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'chassis_match.required' => 'Indiquez si le châssis de la carte grise correspond au châssis PRIMA.',
            'equipment_code_match.required' => 'Indiquez si le code équipement correspond.',
            'immobilisation_number_match.required' => 'Indiquez si le n° d\'immobilisation correspond.',
        ];
    }
}
