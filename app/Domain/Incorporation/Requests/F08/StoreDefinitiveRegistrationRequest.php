<?php

namespace App\Domain\Incorporation\Requests\F08;

use App\Domain\Incorporation\Services\PrmResolver;
use Illuminate\Foundation\Http\FormRequest;

class StoreDefinitiveRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('registration.manage') ?? false;
    }

    public function rules(): array
    {
        $prm = app(PrmResolver::class);
        $regex = $prm->registrationNumberRegex();
        $example = $prm->registrationNumberExample();

        return [
            'vehicle_id' => ['required', 'uuid', 'exists:vehicles,id'],
            'number' => [
                'required',
                'string',
                'max:50',
                function ($attr, $value, $fail) use ($regex, $example) {
                    if (!@preg_match($regex, (string) $value)) {
                        $fail("CT-F08-01 : format invalide. Exemple attendu : {$example}");
                    }
                },
            ],
            'issue_date' => ['required', 'date', 'before_or_equal:today'],
            'chassis_number' => ['required', 'string', 'max:50'],
            'chassis_discrepancy_notes' => ['nullable', 'string', 'max:1000'],
            // CT-F08-03 : carte grise obligatoire
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'admin_reference' => ['nullable', 'string', 'max:100'],
            // RG-F08-02 : la pose des plaques est confirmée à la saisie définitive
            'posted_date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        $prm = app(PrmResolver::class);
        return [
            'number.regex' => 'CT-F08-01 : format invalide. Exemple attendu : ' . $prm->registrationNumberExample(),
            'document.required' => 'CT-F08-03 : la carte grise est obligatoire pour l\'immatriculation définitive.',
            'posted_date.required' => 'RG-F08-02 : la date de pose des plaques définitives est obligatoire.',
        ];
    }
}
