<?php

namespace App\Domain\Incorporation\Requests\F06;

use App\Domain\Incorporation\Models\Financing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * F06 RG-F06-04 : en fonds propres, la référence du bon de commande J@DE
 * et la facture pro forma sont obligatoires.
 *
 * CT-F06-02 : unicité globale de jade_order_reference (défense secondaire — la
 * contrainte DB unique(jade_order_reference) est la garantie ultime).
 */
class UpdateFundsOwnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('financing.manage') ?? false;
    }

    public function rules(): array
    {
        $financing = $this->route('financing');
        $financingId = $financing instanceof Financing ? $financing->id : null;

        $finalize = $this->boolean('finalize');

        return [
            'jade_order_reference' => [
                $finalize ? 'required' : 'nullable',
                'string', 'max:50', 'regex:/^[A-Z0-9\-\/]+$/i',
                Rule::unique('financings', 'jade_order_reference')->ignore($financingId),
            ],
            'pro_forma_invoice' => [
                $finalize ? 'required' : 'nullable',
                'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240',
            ],
            'finalize' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'jade_order_reference.required' => 'RG-F06-04 : la référence du bon de commande J@DE est obligatoire pour finaliser.',
            'jade_order_reference.unique' => 'CT-F06-02 : cette référence J@DE est déjà utilisée sur un autre financement.',
            'jade_order_reference.regex' => 'Format J@DE invalide (lettres, chiffres, tirets, slash uniquement).',
            'pro_forma_invoice.required' => 'RG-F06-04 : la facture pro forma est obligatoire pour finaliser.',
        ];
    }
}
