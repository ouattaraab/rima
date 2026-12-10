<?php

namespace App\Domain\Incorporation\Requests\F03;

use Illuminate\Foundation\Http\FormRequest;

class DbcgDecisionRequest extends FormRequest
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
            'motif.required' => 'Un motif de decision DBCG est obligatoire.',
            'motif.min' => 'Le motif de decision doit comporter au moins 10 caracteres.',
        ];
    }
}
