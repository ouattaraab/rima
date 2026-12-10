<?php

namespace App\Domain\Referential\Requests\F42;

use Illuminate\Foundation\Http\FormRequest;

class UpdateReferentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('referential.manage') ?? false;
    }

    public function rules(): array
    {
        // Code et famille immuables (RG-F42-05 stabilite identifiant)
        return [
            'label' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'owner_direction' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
