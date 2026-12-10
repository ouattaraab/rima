<?php

namespace App\Domain\Fuel\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreFuelQuotaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'quotable_type' => 'required|in:vehicle,direction,structure',
            'quotable_id' => 'required|uuid',
            'period_type' => 'required|in:monthly,quarterly,yearly',
            'period_start' => 'required|date',
            'period_end' => 'required|date|after:period_start',
            'quota_liters' => 'required|numeric|min:1',
            'quota_amount' => 'nullable|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'quotable_type.required' => 'Le type d\'entité est obligatoire.',
            'quotable_type.in' => 'Type invalide. Choisissez véhicule, direction ou structure.',
            'quotable_id.required' => 'L\'entité est obligatoire.',
            'period_type.required' => 'La période est obligatoire.',
            'period_start.required' => 'La date de début est obligatoire.',
            'period_end.required' => 'La date de fin est obligatoire.',
            'period_end.after' => 'La date de fin doit être après la date de début.',
            'quota_liters.required' => 'Le quota en litres est obligatoire.',
            'quota_liters.min' => 'Le quota doit être d\'au moins 1 litre.',
        ];
    }
}
