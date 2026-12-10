<?php

namespace App\Domain\Fuel\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFuelRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => 'required|uuid|exists:vehicles,id',
            'driver_id' => 'nullable|uuid|exists:users,id',
            'fuel_type_id' => 'required|uuid|exists:fuel_types,id',
            'source' => 'required|in:station_interne,station_externe,carte_carburant,cuve,bon_carburant',
            'quantity_liters' => 'required|numeric|min:0.01|max:9999.99',
            'unit_price' => 'required|numeric|min:0.01',
            'total_cost' => 'required|numeric|min:0.01',
            'mileage_at_fill' => 'nullable|integer|min:0',
            'fill_date' => 'required|date|before_or_equal:today',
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
            'vehicle_id.required' => 'Le véhicule est obligatoire.',
            'vehicle_id.exists' => 'Ce véhicule n\'existe pas.',
            'fuel_type_id.required' => 'Le type de carburant est obligatoire.',
            'source.required' => 'La source d\'approvisionnement est obligatoire.',
            'source.in' => 'Source invalide.',
            'quantity_liters.required' => 'La quantité est obligatoire.',
            'quantity_liters.min' => 'La quantité doit être supérieure à 0.',
            'unit_price.required' => 'Le prix unitaire est obligatoire.',
            'total_cost.required' => 'Le montant total est obligatoire.',
            'fill_date.required' => 'La date du plein est obligatoire.',
            'fill_date.before_or_equal' => 'La date ne peut pas être dans le futur.',
            'card_number.required_if' => 'Le numéro de carte est obligatoire pour une carte carburant.',
            'bon_number.required_if' => 'Le numéro de bon est obligatoire pour un bon carburant.',
            'receipt_photo.image' => 'Le fichier doit être une image.',
            'receipt_photo.max' => 'L\'image ne doit pas dépasser 5 Mo.',
        ];
    }
}
