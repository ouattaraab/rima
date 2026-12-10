<?php

namespace App\Domain\Compliance\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateViolationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vehicle_id' => 'sometimes|uuid|exists:vehicles,id',
            'driver_id' => 'nullable|uuid|exists:users,id',
            'type' => 'sometimes|in:exces_vitesse,stationnement,defaut_assurance,defaut_visite,defaut_permis,feu_rouge,telephone,autre',
            'violation_date' => 'sometimes|date|before_or_equal:today',
            'location' => 'nullable|string|max:255',
            'fine_amount' => 'sometimes|numeric|min:0.01',
            'due_date' => 'nullable|date|after:violation_date',
            'description' => 'nullable|string|max:2000',
            'photos' => 'nullable|array',
            'photos.*' => 'nullable|image|max:5120',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_date' => 'nullable|date',
            'payment_status' => 'sometimes|in:unpaid,partial,paid',
            'payment_reference' => 'nullable|string|max:50',
            'status' => 'sometimes|in:draft,confirmed,paid,contested',
        ];
    }

    public function messages(): array
    {
        return [
            'vehicle_id.exists' => 'Ce vehicule n\'existe pas.',
            'type.in' => 'Type d\'infraction invalide.',
            'violation_date.before_or_equal' => 'La date de l\'infraction ne peut pas etre dans le futur.',
            'fine_amount.min' => 'Le montant de l\'amende doit etre superieur a 0.',
            'due_date.after' => 'La date limite doit etre posterieure a la date de l\'infraction.',
            'paid_amount.min' => 'Le montant paye doit etre positif.',
            'payment_status.in' => 'Statut de paiement invalide.',
            'payment_reference.max' => 'La reference de paiement ne doit pas depasser 50 caracteres.',
            'status.in' => 'Statut invalide.',
        ];
    }
}
