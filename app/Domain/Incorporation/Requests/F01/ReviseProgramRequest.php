<?php

namespace App\Domain\Incorporation\Requests\F01;

use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * F01 - Révision post-validation (RG-F01-09).
 * Trace un motif obligatoire + la modification demandée.
 */
class ReviseProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('program.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'motif' => ['required', 'string', 'min:10', 'max:2000'],

            // Révision du cartouche (optionnel)
            'budget_reference' => ['nullable', 'string', 'max:100'],
            'dg_decision_reference' => ['nullable', 'string', 'max:100'],
            'dg_decision_date' => ['nullable', 'date'],
            'budget_validation_date' => ['nullable', 'date'],
            'notified_amount' => ['nullable', 'numeric', 'min:0'],

            // Révision d'une ligne (optionnel) — alternatif
            'line_action' => ['nullable', Rule::in(['create', 'update', 'delete'])],
            'line_id' => ['nullable', 'uuid'],

            // Champs d'une ligne (si create / update)
            'line_nature' => ['nullable', Rule::in(['Vehicule', 'Moto'])],
            'line_contract_type' => ['nullable', Rule::in(['Flotte', 'Contrat'])],
            'line_category_code' => ['nullable', 'string', 'max:50'],
            'line_need_type' => ['nullable', Rule::in(['renouvellement', 'extension'])],
            'line_equipment_code' => ['nullable', 'string', 'max:50'],
            'line_structure_code' => ['nullable', 'string', 'max:20'],
            'line_beneficiary_matricule' => ['nullable', 'string', 'max:10'],
            'line_beneficiary_pool' => ['sometimes', 'boolean'],
            'line_desired_delivery_date' => ['nullable', 'date'],
            'line_quarter' => ['nullable', 'integer', 'min:1', 'max:4'],
            'line_unit_budget' => ['nullable', 'numeric', 'min:1'],
            'line_budgeted_model_code' => ['nullable', 'string', 'max:50'],
            'line_replaced_vehicle_chassis' => ['nullable', 'string', 'max:50'],
            'line_prevision_financing' => ['nullable', Rule::in(['credit_bail', 'funds_own'])],
            'line_observations' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'motif.required' => "Le motif de la revision est obligatoire (RG-F01-09).",
            'motif.min' => "Le motif doit faire au moins 10 caracteres.",
        ];
    }

    /**
     * Libelles francais des champs pour les messages de validation (CDC p.19).
     */
    public function attributes(): array
    {
        return [
            'motif'                          => 'Motif de la revision',
            'budget_reference'               => 'Reference budget',
            'dg_decision_reference'          => 'Reference decision DG',
            'dg_decision_date'               => 'Date de decision DG',
            'budget_validation_date'         => 'Date de validation du budget',
            'notified_amount'                => 'Montant notifie',
            'line_action'                    => 'Action sur la ligne',
            'line_nature'                    => 'Nature',
            'line_contract_type'             => 'Type de contrat',
            'line_category_code'             => 'Categorie',
            'line_need_type'                 => 'Type de besoin',
            'line_equipment_code'            => 'Code equipement',
            'line_structure_code'            => 'Structure',
            'line_beneficiary_matricule'     => 'Matricule beneficiaire',
            'line_beneficiary_pool'          => 'Pool',
            'line_desired_delivery_date'     => 'Date de livraison souhaitee',
            'line_quarter'                   => 'Trimestre',
            'line_unit_budget'               => 'Budget unitaire',
            'line_budgeted_model_code'       => 'Modele budgete',
            'line_replaced_vehicle_chassis'  => 'Chassis du vehicule remplace',
            'line_prevision_financing'       => 'Mode de financement previsionnel',
            'line_observations'              => 'Observations',
        ];
    }
}
