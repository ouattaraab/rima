<?php

namespace App\Domain\Incorporation\Requests\F04;

use Illuminate\Foundation\Http\FormRequest;

class StoreSourcingOfferRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sourcing.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'model_code' => ['required', 'string', 'max:50', 'exists:grid_models,code'],
            'dealer_name' => ['required', 'string', 'max:255'],
            'price_ht' => ['required', 'numeric', 'min:1'], // obligatoire pour calcul écart RG-F04-04
            'price_ttc' => ['nullable', 'numeric', 'min:0'],
            'delivery_lead_weeks' => ['nullable', 'integer', 'min:0'],
            'warranty_duration_months' => ['nullable', 'integer', 'min:0'],
            'warranty_km' => ['nullable', 'integer', 'min:0'],
            'options_json' => ['nullable', 'array'],
            'technical_specs_json' => ['nullable', 'array'],
            'comments' => ['nullable', 'string', 'max:2000'],

            // Fiche technique + (offre OU pro forma) obligatoires (RG-F04-03) — contrôle serveur dans SourcingService
            'offer_path' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            'pro_forma_path' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
            'technical_sheet_path' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
        ];
    }

    public function validated($key = null, $default = null)
    {
        $data = parent::validated($key, $default);
        // Fusionner dealer_name dans options_json (MVP1 : pas de table dealers)
        $options = $data['options_json'] ?? [];
        if (isset($data['dealer_name'])) {
            $options['dealer_name'] = $data['dealer_name'];
        }
        $data['options_json'] = $options;
        unset($data['dealer_name']);
        return $data;
    }
}
