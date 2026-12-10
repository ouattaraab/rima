<?php

namespace App\Domain\Incorporation\Requests\F08;

use Illuminate\Foundation\Http\FormRequest;

class UpdateRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('registration.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'number' => ['sometimes', 'string', 'max:50'],
            'validity_start' => ['nullable', 'date'],
            'validity_end' => ['nullable', 'date'],
            'posted_date' => ['nullable', 'date'],
            'admin_reference' => ['nullable', 'string', 'max:100'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }
}
