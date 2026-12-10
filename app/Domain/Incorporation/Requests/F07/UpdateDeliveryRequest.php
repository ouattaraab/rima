<?php

namespace App\Domain\Incorporation\Requests\F07;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDeliveryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delivery.manage') ?? false;
    }

    public function rules(): array
    {
        $deliveryId = $this->route('delivery')?->id ?? $this->route('delivery');

        return [
            'availability_notified_date' => ['nullable', 'date'],
            'delivery_date' => ['sometimes', 'date'],
            'delivery_place' => ['nullable', 'string', 'max:255'],
            'delivery_bl_number' => ['sometimes', 'string', 'max:100'],
            'delivery_mileage' => ['nullable', 'integer', 'min:0'],
            'vehicle_registration_date' => ['nullable', 'date'],
            'technical_inspection_date' => ['nullable', 'date'],
            'provisional_plate' => ['nullable', 'string', 'max:20'],
            'final_plate' => ['nullable', 'string', 'max:20'],

            'chassis_number' => [
                'nullable', 'string', 'max:50',
                Rule::unique('deliveries', 'chassis_number')->ignore($deliveryId),
                Rule::unique('vehicles', 'chassis_number'),
            ],
            'chassis_readable' => ['sometimes', 'boolean'],
            'engine_number' => ['nullable', 'string', 'max:50'],
            'vehicle_version' => ['nullable', 'string', 'max:100'],
            'manufacturing_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'color_received' => ['nullable', 'string', 'max:50'],
            'energy_type' => ['nullable', 'string', 'max:30'],

            'fiscal_power' => ['nullable', 'integer', 'min:0'],
            'transmission_type' => ['nullable', 'string', 'max:30'],
            'seats_count' => ['nullable', 'integer', 'min:1', 'max:120'],
            'ptac_kg' => ['nullable', 'integer', 'min:0'],
            'payload_kg' => ['nullable', 'integer', 'min:0'],
            'engine_displacement_cm3' => ['nullable', 'integer', 'min:0'],

            'warranty_months' => ['nullable', 'integer', 'min:0'],
            'warranty_km' => ['nullable', 'integer', 'min:0'],

            'dotation' => ['nullable', 'array'],

            'insurance_company' => ['nullable', 'string', 'max:150'],
            'insurance_policy_number' => ['nullable', 'string', 'max:100'],
            'insurance_start_date' => ['nullable', 'date'],
            'insurance_end_date' => ['nullable', 'date'],

            'sive_control_done' => ['sometimes', 'boolean'],
            'sive_control_date' => ['nullable', 'date'],

            // Documents (CT-F07-02)
            'bl_path' => ['nullable', 'string', 'max:500'],
            'conformity_certificate_path' => ['nullable', 'string', 'max:500'],
            'provisional_reg_doc_path' => ['nullable', 'string', 'max:500'],
            'vignette_path' => ['nullable', 'string', 'max:500'],
            'grey_card_path' => ['nullable', 'string', 'max:500'],
            'warranty_book_path' => ['nullable', 'string', 'max:500'],

            'gps_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'gps_longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'gps_accuracy' => ['nullable', 'numeric', 'min:0'],

            'photos' => ['nullable', 'array'],
            'real_characteristics' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'chassis_number.unique' => 'CT-F07-01 : ce numéro de châssis existe déjà dans PRIMA.',
        ];
    }
}
