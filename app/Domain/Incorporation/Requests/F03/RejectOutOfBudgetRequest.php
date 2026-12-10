<?php

namespace App\Domain\Incorporation\Requests\F03;

use Illuminate\Foundation\Http\FormRequest;

class RejectOutOfBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('out_of_budget.validate_dbcg') ?? false;
    }

    public function rules(): array
    {
        return [
            'motif' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'motif.required' => 'Le motif de rejet est obligatoire (RG-F03-09).',
            'motif.min' => 'Le motif de rejet doit comporter au moins 10 caracteres.',
        ];
    }
}
