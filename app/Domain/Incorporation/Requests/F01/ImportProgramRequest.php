<?php

namespace App\Domain\Incorporation\Requests\F01;

use Illuminate\Foundation\Http\FormRequest;

class ImportProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('program.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'exercise_year' => ['required', 'integer', 'digits:4', 'min:2020', 'max:2100'],
            'file' => [
                'required',
                'file',
                'mimes:xlsx,xls',
                'max:10240', // 10 Mo
            ],
            'budget_reference' => ['nullable', 'string', 'max:100'],
            'dg_decision_reference' => ['nullable', 'string', 'max:100'],
            'dg_decision_date' => ['nullable', 'date'],
            'notified_amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => "Le fichier doit etre au format Excel (.xlsx ou .xls) (CT-F01-01).",
            'file.max' => "Taille maximum 10 Mo.",
        ];
    }

    /**
     * Libelles francais des champs pour les messages de validation.
     */
    public function attributes(): array
    {
        return [
            'exercise_year'         => 'Exercice',
            'file'                  => 'Fichier',
            'budget_reference'      => 'Reference budget',
            'dg_decision_reference' => 'Reference decision DG',
            'dg_decision_date'      => 'Date de decision DG',
            'notified_amount'       => 'Montant notifie',
        ];
    }
}
