<?php

namespace App\Domain\Incorporation\Requests\F06;

use Illuminate\Foundation\Http\FormRequest;

/**
 * F06 création d'un financement.
 *
 * Nomenclature CDC :
 *   RG-F06-01 : dérogation obligatoire si mode != défaut
 *   RG-F06-02 : banque obligatoire en crédit-bail
 *   RG-F06-04 : jade_order_reference + pro_forma validés au moment de la finalisation (UpdateFundsOwnRequest)
 */
class StoreFinancingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('financing.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'order_id' => ['required', 'uuid', 'exists:orders,id'],
            'mode' => ['required', 'in:funds_own,credit_bail'],
            'bank_id' => ['nullable', 'uuid', 'exists:banks,id', 'required_if:mode,credit_bail'],
            'financing_duration_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'derogation_motif' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'bank_id.required_if' => 'RG-F06-02 : la banque est obligatoire pour un crédit-bail.',
        ];
    }
}
