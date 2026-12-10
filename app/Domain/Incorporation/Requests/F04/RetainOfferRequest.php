<?php

namespace App\Domain\Incorporation\Requests\F04;

use App\Domain\Incorporation\Services\SourcingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form Request dédié à la retention d'une offre comparative.
 *
 * CT-F04-01 : si le modèle retenu diffère du modèle budgété, un motif codifié
 * est OBLIGATOIRE (3 valeurs CDC — arrêt production / disponibilité insuffisante /
 * évolution besoin). Le motif libre reste optionnel pour détailler le contexte.
 *
 * La vérification contextuelle (modèle identique → motif facultatif, modèle différent →
 * motif obligatoire) se fait côté service, car on dépend de l'offre et du sourcing.
 */
class RetainOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sourcing.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'change_motif_code' => ['nullable', Rule::in(array_keys(SourcingService::CHANGE_MOTIF_CODES))],
            'change_motif' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'change_motif_code.in' => 'Le motif de changement doit être l\'une des 3 valeurs CDC : arrêt production / disponibilité insuffisante / évolution besoin.',
        ];
    }
}
