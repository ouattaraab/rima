<?php

namespace App\Domain\VehicleGrid\Requests\F41;

use App\Domain\VehicleGrid\Models\GridModel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubstituteGridModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('grid.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50', 'unique:grid_models,code'],
            'nature' => ['required', Rule::in(GridModel::NATURES)],
            'category_code' => ['required', 'string', 'max:50'],
            'usage' => ['nullable', 'string', 'max:100'],
            'brand' => ['required', 'string', 'max:100'],
            'model' => ['required', 'string', 'max:100'],
            'version' => ['nullable', 'string', 'max:100'],
            'technical_specs' => ['nullable', 'array'],
            'options' => ['nullable', 'array'],
            'reference_price' => ['required', 'numeric', 'min:0'],
            'price_date' => ['required', 'date'],
            'dealer_ids' => ['nullable', 'array'],
            'warranty_duration_months' => ['nullable', 'integer', 'min:0'],
            'warranty_km' => ['nullable', 'integer', 'min:0'],
            'delivery_lead_weeks' => ['nullable', 'integer', 'min:0'],
            'motif' => ['required', 'string', 'max:500'],
            // RG-F41-06 + CT-F41-02 : justificatifs obligatoires (fiche technique, offre ou pro forma).
            'attachments' => ['required', 'array', 'min:1'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png,xlsx,xls,doc,docx', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'attachments.required' => 'RG-F41-06 : au moins un justificatif (fiche technique, offre ou pro forma) est obligatoire pour toute substitution.',
            'attachments.min' => 'RG-F41-06 : au moins un justificatif est obligatoire.',
        ];
    }
}
