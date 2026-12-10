<?php

namespace App\Domain\Incorporation\Requests\F07;

use Illuminate\Foundation\Http\FormRequest;

class ValidateDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delivery.validate') ?? false;
    }

    public function rules(): array
    {
        return [
            'comment' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
