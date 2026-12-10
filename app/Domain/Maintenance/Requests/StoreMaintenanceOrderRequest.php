<?php

namespace App\Domain\Maintenance\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => 'required|uuid|exists:vehicles,id',
            'garage_id' => 'nullable|uuid|exists:garages,id',
            'type' => 'required|in:preventive,corrective',
            'category' => 'required|in:vidange,freins,pneus,carrosserie,electrique,climatisation,moteur,suspension,transmission_repair,autre',
            'priority' => 'required|in:low,medium,high,urgent',
            'description' => 'required|string|max:2000',
            'diagnosis' => 'nullable|string|max:2000',
            'entry_date' => 'required|date',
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
            'vehicle_id.required' => 'Le vehicule est obligatoire.',
            'vehicle_id.exists' => 'Ce vehicule n\'existe pas.',
            'type.required' => 'Le type de maintenance est obligatoire.',
            'type.in' => 'Type de maintenance invalide.',
            'category.required' => 'La categorie est obligatoire.',
            'category.in' => 'Categorie invalide.',
            'priority.required' => 'La priorite est obligatoire.',
            'priority.in' => 'Priorite invalide.',
            'description.required' => 'La description est obligatoire.',
            'description.max' => 'La description ne doit pas depasser 2000 caracteres.',
            'entry_date.required' => 'La date d\'entree est obligatoire.',
            'estimated_completion.after_or_equal' => 'La date estimee de fin doit etre posterieure a la date d\'entree.',
            'labor_cost.min' => 'Le cout main d\'oeuvre doit etre positif.',
            'parts_cost.min' => 'Le cout des pieces doit etre positif.',
            'total_cost.min' => 'Le cout total doit etre positif.',
        ];
    }
}
