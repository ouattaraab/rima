<?php

namespace App\Domain\Incorporation\Requests\F02;

use App\Domain\Vehicle\Models\Vehicle;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MatchRenewalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('renewal.manage') ?? false;
    }

    /**
     * Lot 3 F02 (CT-F02-02) : valide que le vehicule existe ET qu'il est au statut "En service".
     * Regle F02 : la ligne ciblee doit etre de type 'renouvellement' (les 'extension'
     * ne sont pas rapprochables - verifie via withValidator a partir de la route).
     */
    public function rules(): array
    {
        return [
            'vehicle_id' => [
                'required',
                'uuid',
                Rule::exists('vehicles', 'id')->where('status', Vehicle::STATUS_IN_SERVICE),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.required' => 'Veuillez selectionner un vehicule a renouveler.',
            'vehicle_id.exists'   => 'Vehicule introuvable ou non eligible : seul le statut "En service" est autorise (CT-F02-02).',
        ];
    }

    /**
     * Libelles francais des champs pour les messages de validation.
     */
    public function attributes(): array
    {
        return [
            'vehicle_id' => 'Vehicule a renouveler',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $line = $this->route('line');
            if ($line && $line->need_type !== 'renouvellement') {
                $v->errors()->add(
                    'vehicle_id',
                    "Seules les lignes de type 'renouvellement' peuvent etre rapprochees avec un vehicule du parc."
                );
            }
        });
    }
}
