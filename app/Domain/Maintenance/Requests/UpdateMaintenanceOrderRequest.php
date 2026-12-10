<?php

namespace App\Domain\Maintenance\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMaintenanceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => 'sometimes|uuid|exists:vehicles,id',
            'garage_id' => 'nullable|uuid|exists:garages,id',
            'type' => 'sometimes|in:preventive,corrective',
            'category' => 'sometimes|in:vidange,freins,pneus,carrosserie,electrique,climatisation,moteur,suspension,transmission_repair,autre',
            'priority' => 'sometimes|in:low,medium,high,urgent',
            'description' => 'sometimes|string|max:2000',
            'diagnosis' => 'nullable|string|max:2000',
            'entry_date' => 'sometimes|date',
            'estimated_completion' => 'nullable|date|after_or_equal:entry_date',
            'mileage_at_entry' => 'nullable|integer|min:0',
            'labor_cost' => 'nullable|numeric|min:0',
            'parts_cost' => 'nullable|numeric|min:0',
            'actual_cost' => 'nullable|numeric|min:0',
            'assigned_to' => 'nullable|uuid|exists:users,id',
            'notes' => 'nullable|string|max:2000',
            'internal_notes' => 'nullable|string|max:2000',
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.exists' => 'Ce vehicule n\'existe pas.',
            'type.in' => 'Type de maintenance invalide.',
            'category.in' => 'Categorie invalide.',
            'priority.in' => 'Priorite invalide.',
            'estimated_completion.after_or_equal' => 'La date estimee de fin doit etre posterieure a la date d\'entree.',
        ];
    }
}
