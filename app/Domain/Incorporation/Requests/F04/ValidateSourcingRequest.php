<?php

namespace App\Domain\Incorporation\Requests\F04;

use App\Domain\Incorporation\Services\SourcingService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ValidateSourcingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sourcing.validate') ?? false;
    }

    public function rules(): array
    {
        return [
            'validation_session_date' => ['required', 'date', 'before_or_equal:today'],

            // RG-F04-05 : participants strictement typés {user_id, direction}.
            // Chaque direction (DLA, DCGFL, DBCG) doit être représentée au moins 1 fois
            // — contrôle serveur final dans SourcingService::enforceTripartiteSession().
            'validation_participants' => ['required', 'array', 'min:3'],
            'validation_participants.*.user_id' => ['required', 'uuid', 'exists:users,id'],
            'validation_participants.*.direction' => ['required', Rule::in(SourcingService::REQUIRED_SESSION_DIRECTIONS)],
            'validation_participants.*.name' => ['nullable', 'string', 'max:255'],

            // RG-F04-07 / CT-F04-05 : quantité validée obligatoire, contrôle du plafond serveur.
            'validated_quantity' => ['required', 'integer', 'min:1'],

            'comparison_notes' => ['nullable', 'string', 'max:3000'],

            // RG-F04-06 : justification requise uniquement si écart > seuil (contrôle serveur).
            'supervisor_approval_motif' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'validation_participants.required' => 'Au moins un représentant DLA, DCGFL et DBCG doit assister à la séance de validation (RG-F04-05).',
            'validation_participants.min' => 'La séance de validation doit réunir au moins un représentant des 3 directions (DLA, DCGFL, DBCG).',
            'validation_participants.*.user_id.required' => 'Chaque participant doit être un utilisateur PRIMA.',
            'validation_participants.*.direction.in' => 'La direction du participant doit être l\'une de : DLA, DCGFL, DBCG.',
            'validated_quantity.required' => 'La quantité validée en séance est obligatoire (RG-F04-07).',
            'validated_quantity.min' => 'La quantité validée doit être ≥ 1.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Enrichit chaque participant avec le nom lu en base (fiabilise la trace).
        $participants = $this->input('validation_participants', []);
        if (is_array($participants) && count($participants) > 0) {
            $ids = array_filter(array_map(fn ($p) => is_array($p) ? ($p['user_id'] ?? null) : null, $participants));
            $users = \App\Domain\User\Models\User::whereIn('id', $ids)->get(['id', 'last_name', 'first_name']);
            $enriched = [];
            foreach ($participants as $p) {
                if (!is_array($p) || empty($p['user_id'])) {
                    continue;
                }
                $u = $users->firstWhere('id', $p['user_id']);
                $enriched[] = array_merge($p, [
                    'name' => $u ? trim(($u->first_name ?? '') . ' ' . ($u->last_name ?? '')) : ($p['name'] ?? null),
                ]);
            }
            $this->merge(['validation_participants' => $enriched]);
        }
    }
}
