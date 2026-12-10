<?php

namespace App\Domain\Incorporation\Requests\F06;

use Illuminate\Foundation\Http\FormRequest;

/**
 * RG-F06-01 : si le mode choisi n'est pas le mode par defaut, derogation obligatoire.
 */
class DerogationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('financing.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'derogation_motif' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'derogation_motif.required' => 'RG-F06-01 : motif de derogation obligatoire.',
            'derogation_motif.min' => 'Motif trop court : detaillez au moins 10 caracteres.',
        ];
    }
}
