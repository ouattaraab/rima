<?php

namespace App\Domain\Referential\Requests\F42;

use App\Domain\Referential\Models\Referential;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReferentialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('referential.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'unique:referentials,code'],
            'family' => ['required', Rule::in(Referential::FAMILIES)],
            'label' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'owner_direction' => ['nullable', 'string', 'max:50'],
            'is_system' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
