<?php

namespace App\Domain\Incorporation\Requests\F02;

use Illuminate\Foundation\Http\FormRequest;

class EarlyRenewalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('renewal.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'motif' => ['required', 'string', 'max:100'],
            'justification' => ['required', 'string', 'min:20'],
            'requesting_direction' => ['required', 'string', 'max:50'],
            'beneficiary_matricule' => ['nullable', 'string', 'max:10'],
            'beneficiary_pool' => ['sometimes', 'boolean'],
            'unit_estimate' => ['nullable', 'numeric', 'min:0'],
            'desired_delivery_date' => ['nullable', 'date', 'after:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'motif.required' => 'Le motif est obligatoire (RG-F02-06).',
            'justification.required' => 'La justification detaillee est obligatoire (RG-F02-06).',
            'justification.min' => 'La justification doit comporter au moins 20 caracteres.',
        ];
    }

    /**
     * Libelles francais des champs pour les messages de validation (RG-F02-06).
     */
    public function attributes(): array
    {
        return [
            'motif'                 => 'Motif',
            'justification'         => 'Justification detaillee',
            'requesting_direction'  => 'Direction demandeuse',
            'beneficiary_matricule' => 'Matricule beneficiaire',
            'beneficiary_pool'      => 'Pool',
            'unit_estimate'         => 'Estimation unitaire',
            'desired_delivery_date' => 'Date de livraison souhaitee',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'beneficiary_pool' => $this->boolean('beneficiary_pool'),
        ]);
    }
}
