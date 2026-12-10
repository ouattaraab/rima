<?php

namespace App\Domain\Compliance\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreViolationRequest extends FormRequest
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
            'type' => 'required|in:exces_vitesse,stationnement,defaut_assurance,defaut_visite,defaut_permis,feu_rouge,telephone,autre',
            'violation_date' => 'required|date|before_or_equal:today',
            'location' => 'nullable|string|max:255',
            'fine_amount' => 'required|numeric|min:0.01',
            'due_date' => 'nullable|date|after:violation_date',
            'description' => 'nullable|string|max:2000',
            'photos' => 'nullable|array',
            'photos.*' => 'nullable|image|max:5120',
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.required' => 'Le vehicule est obligatoire.',
            'vehicle_id.exists' => 'Ce vehicule n\'existe pas.',
            'type.required' => 'Le type d\'infraction est obligatoire.',
            'type.in' => 'Type d\'infraction invalide.',
            'violation_date.required' => 'La date de l\'infraction est obligatoire.',
            'violation_date.before_or_equal' => 'La date de l\'infraction ne peut pas etre dans le futur.',
            'fine_amount.required' => 'Le montant de l\'amende est obligatoire.',
            'fine_amount.min' => 'Le montant de l\'amende doit etre superieur a 0.',
            'due_date.after' => 'La date limite doit etre posterieure a la date de l\'infraction.',
            'description.max' => 'La description ne doit pas depasser 2000 caracteres.',
            'photos.*.image' => 'Les fichiers doivent etre des images.',
            'photos.*.max' => 'Chaque image ne doit pas depasser 5 Mo.',
        ];
    }
}
