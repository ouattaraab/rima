<?php

namespace App\Domain\Incorporation\Requests\F01;

use App\Domain\Incorporation\Models\Program;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('program.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'exercise_year' => [
                'required',
                'integer',
                'digits:4',
                'min:2020',
                'max:2100',
                Rule::unique('vehicle_programs', 'exercise_year'),
            ],
            // CDC p.19 : "Reference de validation du budget" = Reference DG + date, obligatoire.
            'budget_reference' => ['required', 'string', 'max:100'],
            'dg_decision_reference' => ['required', 'string', 'max:100'],
            'dg_decision_date' => ['required', 'date'],
            'budget_validation_date' => ['nullable', 'date'],
            'consolidated_amount' => ['nullable', 'numeric', 'min:0'],
            'notified_amount' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'exercise_year.unique' => "Un programme existe deja pour cet exercice (RG-F01-01).",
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
            'consolidated_amount'    => 'Montant consolide',
            'notified_amount'        => 'Montant notifie',
        ];
    }
}
