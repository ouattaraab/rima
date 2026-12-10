<?php

namespace App\Domain\Incorporation\Requests\F03;

use Illuminate\Foundation\Http\FormRequest;

class ReportOutOfBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('out_of_budget.validate_dbcg') ?? false;
    }

    public function rules(): array
    {
        return [
            'motif' => ['required', 'string', 'min:10', 'max:2000'],
            'reexamination_date' => ['required', 'date', 'after:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'reexamination_date.required' => 'La date de reexamen est obligatoire pour reporter une demande (RG-F03-09).',
            'reexamination_date.after' => 'La date de reexamen doit etre dans le futur.',
        ];
    }
}
