<?php

namespace App\Domain\Incorporation\Requests\F03;

use Illuminate\Foundation\Http\FormRequest;

class RejectDcgflRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('out_of_budget.validate_dcgfl') ?? false;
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
            'motif.required' => 'Le motif de rejet DCGFL est obligatoire (RG-F03-05).',
            'motif.min' => 'Le motif de rejet DCGFL doit comporter au moins 10 caracteres.',
        ];
    }
}
