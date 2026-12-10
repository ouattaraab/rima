<?php

namespace App\Domain\Incorporation\Requests\F04;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSourcingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sourcing.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'comparison_notes' => ['nullable', 'string', 'max:2000'],
            'announced_delivery_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }
}
