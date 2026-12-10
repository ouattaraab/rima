<?php

namespace App\Domain\Incorporation\Requests\F07;

use Illuminate\Foundation\Http\FormRequest;

class LiftReserveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delivery.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'resolution_notes' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }
}
