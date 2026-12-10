<?php

namespace App\Domain\Incorporation\Requests\F05;

use Illuminate\Foundation\Http\FormRequest;

class AddLinesToOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('order.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'sourcing_ids' => ['required', 'array', 'min:1'],
            'sourcing_ids.*' => ['uuid', 'exists:sourcings,id'],
        ];
    }
}
