<?php

namespace App\Domain\Incorporation\Requests\F05;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('order.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'expected_delivery_date' => ['nullable', 'date'],
            'delivery_terms' => ['nullable', 'string', 'max:2000'],
            'financing_mode' => ['sometimes', 'in:credit_bail,funds_own'],
            'modification_motif' => ['nullable', 'string', 'max:500'],
        ];
    }
}
