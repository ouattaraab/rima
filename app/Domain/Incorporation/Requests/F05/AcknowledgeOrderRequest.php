<?php

namespace App\Domain\Incorporation\Requests\F05;

use Illuminate\Foundation\Http\FormRequest;

/**
 * F05 RG-F05-08 : l'accusé de réception du concessionnaire est OBLIGATOIRE
 * en pièce justificative — pas de passage au statut "ack_received" sans PJ.
 */
class AcknowledgeOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('order.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'ack_received_date' => ['required', 'date', 'before_or_equal:today'],
            // RG-F05-08 : PJ obligatoire (format Scan du bordereau concessionnaire).
            'ack_attachment' => ['required', 'file', 'mimes:pdf,png,jpg,jpeg', 'max:20480'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'ack_attachment.required' => 'RG-F05-08 : la copie de l\'accusé de réception du concessionnaire est obligatoire.',
            'ack_attachment.mimes' => 'Format attendu : PDF, PNG ou JPG (max 20 Mo).',
        ];
    }
}
