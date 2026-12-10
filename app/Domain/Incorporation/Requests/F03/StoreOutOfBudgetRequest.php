<?php

namespace App\Domain\Incorporation\Requests\F03;

use App\Domain\Incorporation\Models\OutOfBudgetAttachment;
use App\Domain\Incorporation\Models\OutOfBudgetRequest;
use App\Domain\Incorporation\Models\ProgramLine;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOutOfBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('out_of_budget.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'need_type' => ['required', Rule::in(array_keys(OutOfBudgetRequest::NATURES))],
            'motif' => ['required', Rule::in(array_keys(OutOfBudgetRequest::MOTIFS))],
            'detailed_justification' => ['required', 'string', 'min:30'],
            'requesting_direction' => ['required', 'string', 'max:50'],
            'beneficiary_matricule' => ['nullable', 'string', 'max:10', 'required_without:beneficiary_pool'],
            'beneficiary_pool' => ['boolean'],
            'nature' => ['required', Rule::in(['Vehicule', 'Moto'])],
            'category_code' => ['required', 'string', 'max:50'],
            // CDC p.27 : "Quantité = 1" (obligatoire).
            'quantity' => ['required', 'integer', 'min:1', 'max:1'],
            'unit_estimate' => ['required', 'numeric', 'min:0.01'],
            'desired_delivery_date' => ['required', 'date', 'after:today'],
            'replaced_vehicle_id' => [
                'nullable',
                'uuid',
                'exists:vehicles,id',
                'required_if:need_type,renouvellement_anticipe',
                // CT-F03-04 : "Remplacement de vehicule deja engage" - Bloquant Saisie.
                function ($attribute, $value, $fail) {
                    if (!$value) {
                        return;
                    }
                    $engagedInOob = OutOfBudgetRequest::query()
                        ->where('replaced_vehicle_id', $value)
                        ->whereNotIn('state', ['rejected'])
                        ->exists();
                    if ($engagedInOob) {
                        $fail('Ce vehicule est deja engage dans une autre demande hors budget (CT-F03-04).');
                        return;
                    }
                    $engagedInProgram = ProgramLine::query()
                        ->where('replaced_vehicle_id', $value)
                        ->whereNotIn('status', ['cancelled'])
                        ->exists();
                    if ($engagedInProgram) {
                        $fail('Ce vehicule est deja engage dans une ligne de programme active (CT-F03-04).');
                    }
                },
            ],
            'attachments' => ['required', 'array', 'min:1'],
            'attachments.*.type' => ['required', Rule::in(array_keys(OutOfBudgetAttachment::ATTACHMENT_TYPES))],
            'attachments.*.file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
            'confirmed_duplicate' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'need_type.in' => 'La nature doit faire partie de la liste CDC (RG-F03-02).',
            'motif.in' => 'Le motif doit faire partie de la liste CDC (RG-F03-02).',
            'attachments.*.type.in' => 'Le type de piece jointe doit faire partie de la liste CDC (RG-F03-02).',
            'detailed_justification.min' => 'La justification detaillee doit faire au moins 30 caracteres (RG-F03-02).',
            'attachments.required' => 'Au moins une piece jointe signee est obligatoire (CT-F03-02).',
            'attachments.min' => 'Au moins une piece jointe signee est obligatoire (CT-F03-02).',
            'quantity.max' => 'La quantite doit etre strictement egale a 1 (CDC p.27).',
            'desired_delivery_date.after' => 'La date de livraison souhaitee doit etre dans le futur.',
            'replaced_vehicle_id.required_if' => 'Pour un renouvellement anticipe, le vehicule a remplacer est obligatoire (RG-F03-08).',
            'unit_estimate.min' => 'Le budget unitaire doit etre superieur a 0.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'beneficiary_pool' => $this->boolean('beneficiary_pool'),
        ]);
    }

    public function validatedWithoutAttachments(): array
    {
        $data = $this->validated();
        unset($data['attachments'], $data['confirmed_duplicate']);
        return $data;
    }
}
