<?php

namespace App\Domain\Incorporation\Requests\F01;

use Illuminate\Foundation\Http\FormRequest;

class ValidateProgramRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('program.validate') ?? false;
    }

    public function rules(): array
    {
        return [
            'confirmation' => ['required', 'accepted'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'confirmation.accepted' => "Vous devez confirmer la validation (RG-F01-08).",
        ];
    }

    /**
     * Libelles francais des champs pour les messages de validation.
     */
    public function attributes(): array
    {
        return [
            'confirmation' => 'Confirmation de validation',
            'notes'        => 'Notes',
        ];
    }
}
