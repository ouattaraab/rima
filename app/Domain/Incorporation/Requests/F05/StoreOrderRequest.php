<?php

namespace App\Domain\Incorporation\Requests\F05;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('order.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'dealer_id' => ['required', 'string', 'max:50'],
            'financing_mode' => ['required', 'in:credit_bail,funds_own'],
            'expected_delivery_date' => ['nullable', 'date', 'after_or_equal:today'],
            'delivery_terms' => ['nullable', 'string', 'max:2000'],
            'sourcing_ids' => ['required', 'array', 'min:1'],
            'sourcing_ids.*' => ['uuid', 'exists:sourcings,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'sourcing_ids.min' => 'Au moins un sourcing doit etre selectionne (CT-F05-01).',
        ];
    }
}
