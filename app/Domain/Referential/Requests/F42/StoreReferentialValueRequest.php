<?php

namespace App\Domain\Referential\Requests\F42;

use App\Domain\Referential\Models\Referential;
use App\Domain\Referential\Models\ReferentialValue;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReferentialValueRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('referential.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:100'],
            'label' => ['required', 'string', 'max:255'],
            'value_json' => ['nullable'],
            'scope_json' => ['nullable'],

            // CT-F42-09 : propriétaire métier obligatoire sur chaque valeur.
            'owner_metier' => ['required', 'string', 'max:50'],

            // CT-F42-10 : format et unité obligatoires pour valider la saisie.
            'value_type' => ['required', Rule::in(ReferentialValue::VALUE_TYPES)],
            'unit' => ['nullable', 'string', 'max:30'],

            // CT-F42-03 : date début obligatoire. RG-F42-08 : rétroactif bloqué sauf correction motivée.
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after:effective_from'],

            'motif' => ['required', 'string', 'min:5', 'max:500'],
            'retroactive_correction_motif' => ['nullable', 'string', 'min:10', 'max:500'],
            'justificatif_path' => ['nullable', 'string', 'max:500'],
            'justificatif_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,xlsx,xls,doc,docx', 'max:10240'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($v) {
            $from = $this->input('effective_from');
            if ($from) {
                $effectiveFrom = CarbonImmutable::parse($from)->startOfDay();
                $today = CarbonImmutable::today();

                // RG-F42-08 / CT-F42-06 : rétroactif accepté uniquement si motif de correction fourni.
                if ($effectiveFrom->lt($today) && !$this->filled('retroactive_correction_motif')) {
                    $v->errors()->add('effective_from',
                        "CT-F42-06 : date d'effet rétroactive refusée. Un motif de correction (champ 'Motif correction rétroactive') est requis."
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'effective_to.after' => 'CT-F42-04 : la date de fin doit être strictement postérieure à la date de début.',
            'value_type.required' => 'CT-F42-10 : indiquez le type de valeur (texte, nombre, montant, durée…).',
            'value_type.in' => 'CT-F42-10 : type de valeur non reconnu.',
            'owner_metier.required' => 'CT-F42-09 : propriétaire métier obligatoire.',
            'motif.required' => 'CT-F42-09 : motif obligatoire.',
            'motif.min' => 'Le motif doit faire au moins 5 caractères.',
        ];
    }
}
