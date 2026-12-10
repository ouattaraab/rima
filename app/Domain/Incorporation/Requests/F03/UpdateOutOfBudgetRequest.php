<?php

namespace App\Domain\Incorporation\Requests\F03;

use App\Domain\Incorporation\Models\OutOfBudgetAttachment;
use App\Domain\Incorporation\Models\OutOfBudgetRequest;
use App\Domain\Incorporation\Models\ProgramLine;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOutOfBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (!$this->user()?->can('out_of_budget.manage')) {
            return false;
        }
        // Laravel binding utilise le nom du parametre du controller (outOfBudgetRequest),
        // pas 'request' (qui collisionne avec le FormRequest). On recupere le modele en
        // essayant les deux noms pour etre robuste.
        $req = $this->route('outOfBudgetRequest') ?? $this->route('request');
        // Seul le createur peut modifier et uniquement en etat draft ou complement_requested.
        return $req
            && in_array($req->state, ['draft', 'complement_requested'], true)
            && $req->created_by === $this->user()->id;
    }

    public function rules(): array
    {
        $currentId = null;
        $req = $this->route('outOfBudgetRequest') ?? $this->route('request');
        if ($req) {
            $currentId = $req->id;
        }

        return [
            'need_type' => ['sometimes', 'required', Rule::in(array_keys(OutOfBudgetRequest::NATURES))],
            'motif' => ['sometimes', 'required', Rule::in(array_keys(OutOfBudgetRequest::MOTIFS))],
            'detailed_justification' => ['sometimes', 'required', 'string', 'min:30'],
            'requesting_direction' => ['sometimes', 'required', 'string', 'max:50'],
            'beneficiary_matricule' => ['nullable', 'string', 'max:10'],
            'beneficiary_pool' => ['boolean'],
            'nature' => ['sometimes', 'required', Rule::in(['Vehicule', 'Moto'])],
            'category_code' => ['sometimes', 'required', 'string', 'max:50'],
            // CDC p.27 : "Quantité = 1" (obligatoire).
            'quantity' => ['sometimes', 'required', 'integer', 'min:1', 'max:1'],
            'unit_estimate' => ['sometimes', 'required', 'numeric', 'min:0.01'],
            'desired_delivery_date' => ['sometimes', 'required', 'date', 'after:today'],
            'replaced_vehicle_id' => [
                'nullable',
                'uuid',
                'exists:vehicles,id',
                // CT-F03-04 : "Remplacement de vehicule deja engage" - Bloquant Saisie.
                function ($attribute, $value, $fail) use ($currentId) {
                    if (!$value) {
                        return;
                    }
                    $engagedInOob = OutOfBudgetRequest::query()
                        ->where('replaced_vehicle_id', $value)
                        ->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))
                        ->whereNotIn('state', ['rejected'])
                        ->exists();
                    if ($engagedInOob) {
                        $fail('Ce vehicule est deja engage dans une autre demande hors budget (CT-F03-04).');
                        return;
                    }
                    $engagedInProgram = ProgramLine::query()
                        ->where('replaced_vehicle_id', $value)
                        ->when($currentId, fn ($q) => $q->where('out_of_budget_request_id', '!=', $currentId))
                        ->whereNotIn('status', ['cancelled'])
                        ->exists();
                    if ($engagedInProgram) {
                        $fail('Ce vehicule est deja engage dans une ligne de programme active (CT-F03-04).');
                    }
                },
            ],
            'new_attachments' => ['nullable', 'array'],
            'new_attachments.*.type' => ['required_with:new_attachments', Rule::in(array_keys(OutOfBudgetAttachment::ATTACHMENT_TYPES))],
            'new_attachments.*.file' => ['required_with:new_attachments', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'need_type.in' => 'La nature doit faire partie de la liste CDC (RG-F03-02).',
            'motif.in' => 'Le motif doit faire partie de la liste CDC (RG-F03-02).',
            'new_attachments.*.type.in' => 'Le type de piece jointe doit faire partie de la liste CDC (RG-F03-02).',
            'quantity.max' => 'La quantite doit etre strictement egale a 1 (CDC p.27).',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('beneficiary_pool')) {
            $this->merge(['beneficiary_pool' => $this->boolean('beneficiary_pool')]);
        }
    }
}
