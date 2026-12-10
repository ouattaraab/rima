<?php

namespace App\Domain\Incorporation\Requests\F05;

use Illuminate\Foundation\Http\FormRequest;

class UploadSignedOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        // RG-F05-09 : signataire mandate uniquement
        return $this->user()?->can('order.sign') ?? false;
    }

    public function rules(): array
    {
        return [
            'signed_file' => ['required', 'file', 'mimes:pdf', 'max:20480'], // 20 Mo max
            'signed_by' => ['required', 'string', 'max:255'],
            'signed_at' => ['nullable', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'signed_file.required' => 'Le PDF signe est obligatoire.',
            'signed_file.mimes' => 'Le scan doit etre au format PDF.',
            'signed_file.max' => 'Le fichier ne doit pas depasser 20 Mo.',
        ];
    }
}
