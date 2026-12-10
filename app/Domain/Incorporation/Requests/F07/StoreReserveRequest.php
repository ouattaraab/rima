<?php

namespace App\Domain\Incorporation\Requests\F07;

use Illuminate\Foundation\Http\FormRequest;

class StoreReserveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delivery.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'severity' => ['required', 'in:minor,major,blocker'],
        ];
    }

    public function messages(): array
    {
        return [
            'description.required' => 'Une description de la reserve est obligatoire.',
            'description.min' => 'La description doit comporter au moins 5 caracteres.',
            'severity.in' => 'La severite doit etre : mineure, majeure ou bloquante.',
        ];
    }
}
