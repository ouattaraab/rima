<?php

namespace App\Domain\Incorporation\Requests\F03;

use Illuminate\Foundation\Http\FormRequest;

class RequestComplementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('out_of_budget.validate_dbcg') ?? false;
    }

    public function rules(): array
    {
        return [
            'notes' => ['required', 'string', 'min:10', 'max:2000'],
            'reexamination_date' => ['nullable', 'date', 'after:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'notes.required' => 'Les notes expliquant les complements demandes sont obligatoires.',
        ];
    }
}
