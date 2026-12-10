<?php

namespace App\Domain\VehicleGrid\Requests\F41;

use App\Domain\VehicleGrid\Models\GridModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGridModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('grid.manage') ?? false;
    }

    public function rules(): array
    {
        // RG-F41-07 : le code ne change jamais. Pas dans les rules.
        return [
            'nature' => ['sometimes', Rule::in(GridModel::NATURES)],
            'category_code' => ['sometimes', 'string', 'max:50'],
            'usage' => ['nullable', 'string', 'max:100'],
            'brand' => ['sometimes', 'string', 'max:100'],
            'model' => ['sometimes', 'string', 'max:100'],
            'version' => ['nullable', 'string', 'max:100'],
            'technical_specs' => ['nullable', 'array'],
            'options' => ['nullable', 'array'],
            'reference_price' => ['sometimes', 'numeric', 'min:0'],
            'price_date' => ['sometimes', 'date'],
            'dealer_ids' => ['nullable', 'array'],
            'warranty_duration_months' => ['nullable', 'integer', 'min:0'],
            'warranty_km' => ['nullable', 'integer', 'min:0'],
            'delivery_lead_weeks' => ['nullable', 'integer', 'min:0'],
            'attachments' => ['nullable', 'array'],
            'motif' => ['required', 'string', 'max:500'], // Motif obligatoire pour toute modification Active (RG-F41-11)
        ];
    }
}
