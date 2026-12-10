<?php

namespace App\Domain\Incorporation\Requests\F06;

use Illuminate\Foundation\Http\FormRequest;

/**
 * F06 CT-F06-01 : bank_id doit être présent sur le financement avant d'enregistrer
 * l'envoi du mail de commande (le contrôle final est dans FinancingService::updateCreditBail).
 */
class UpdateCreditBailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('financing.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'bank_mail_sent_date' => ['nullable', 'date'],
            'contract_received_date' => ['nullable', 'date', 'after_or_equal:bank_mail_sent_date'],
            'contract_signed_sodeci_date' => ['nullable', 'date', 'after_or_equal:contract_received_date'],
            'contract_signed_bank_date' => ['nullable', 'date', 'after_or_equal:contract_signed_sodeci_date'],
            'contract' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
            'contract_number' => ['nullable', 'string', 'max:100'],
            'financing_bond_number' => ['nullable', 'string', 'max:100'],
            'financing_bond_date' => ['nullable', 'date'],
            'financing_duration_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'withdrawal_start_date' => ['nullable', 'date'],
            'withdrawal_amount' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
