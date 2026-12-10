<?php

namespace App\Domain\Incorporation\Requests\F01;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * F01 - Mise à jour du cartouche d'un programme en statut brouillon (RG-F01-02 / RG-F01-08).
 */
class UpdateProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('program.manage') ?? false;
    }

    public function rules(): array
    {
        $programId = $this->route('program')?->id;

        return [
            'exercise_year' => [
                'required',
                'integer',
                'digits:4',
                'min:2020',
                'max:2100',
                Rule::unique('vehicle_programs', 'exercise_year')->ignore($programId),
            ],
            // CDC p.19 : "Reference de validation du budget" = Reference DG + date, obligatoire.
            'budget_reference' => ['required', 'string', 'max:100'],
            'dg_decision_reference' => ['required', 'string', 'max:100'],
            'dg_decision_date' => ['required', 'date'],
            'budget_validation_date' => ['nullable', 'date'],
            'notified_amount' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'exercise_year.unique' => "Un autre programme existe deja pour cet exercice (RG-F01-01).",
        ];
    }

    /**
     * Libelles francais des champs pour les messages de validation (CDC p.19).
     */
    public function attributes(): array
    {
        return [
            'exercise_year'          => 'Exercice',
            'budget_reference'       => 'Reference budget',
            'dg_decision_reference'  => 'Reference decision DG',
            'dg_decision_date'       => 'Date de decision DG',
            'budget_validation_date' => 'Date de validation du budget',
            'notified_amount'        => 'Montant notifie',
        ];
    }
}
