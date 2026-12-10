<?php

namespace App\Domain\Vehicle\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ValidateVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'comment' => 'nullable|string|max:1000',
        ];
    }
}
