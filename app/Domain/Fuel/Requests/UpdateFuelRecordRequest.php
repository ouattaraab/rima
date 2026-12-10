<?php

namespace App\Domain\Fuel\Requests;

use App\Domain\Fuel\Models\FuelRecord;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFuelRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = FuelRecord::find($this->route('record'));
        return $record && $record->isEditable();
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => 'sometimes|uuid|exists:vehicles,id',
            'driver_id' => 'nullable|uuid|exists:users,id',
            'fuel_type_id' => 'sometimes|uuid|exists:fuel_types,id',
            'source' => 'sometimes|in:station_interne,station_externe,carte_carburant,cuve,bon_carburant',
            'quantity_liters' => 'sometimes|numeric|min:0.01|max:9999.99',
            'unit_price' => 'sometimes|numeric|min:0.01',
            'total_cost' => 'sometimes|numeric|min:0.01',
            'mileage_at_fill' => 'nullable|integer|min:0',
            'fill_date' => 'sometimes|date|before_or_equal:today',
            'station_name' => 'nullable|string|max:100',
            'card_number' => 'nullable|required_if:source,carte_carburant|string|max:50',
            'bon_number' => 'nullable|required_if:source,bon_carburant|string|max:50',
            'receipt_photo' => 'nullable|image|max:5120',
            'notes' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'fill_date.before_or_equal' => 'La date ne peut pas être dans le futur.',
            'card_number.required_if' => 'Le numéro de carte est obligatoire pour une carte carburant.',
            'bon_number.required_if' => 'Le numéro de bon est obligatoire pour un bon carburant.',
        ];
    }
}
