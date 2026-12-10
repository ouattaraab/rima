<?php

namespace App\Domain\Incorporation\Requests\F07;

use App\Domain\Incorporation\Models\DeliveryDamage;
use Illuminate\Foundation\Http\FormRequest;

class StoreDamageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delivery.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'location' => ['required', 'in:' . implode(',', DeliveryDamage::LOCATIONS)],
            'severity' => ['required', 'in:' . implode(',', DeliveryDamage::SEVERITIES)],
            'description' => ['required', 'string', 'min:5', 'max:2000'],
            'photo_paths' => ['required', 'array', 'min:1'],
            'photo_paths.*' => ['string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo_paths.required' => 'CT-F07-05 : au moins une photo est obligatoire pour enregistrer un dommage.',
            'photo_paths.min' => 'CT-F07-05 : joignez au moins une photo du dommage.',
        ];
    }
}
