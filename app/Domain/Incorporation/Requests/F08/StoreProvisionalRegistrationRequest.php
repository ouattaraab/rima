<?php

namespace App\Domain\Incorporation\Requests\F08;

use App\Domain\Incorporation\Services\PrmResolver;
use Illuminate\Foundation\Http\FormRequest;

class StoreProvisionalRegistrationRequest extends FormRequest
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
                // CT-F08-01 : format bloquant (PRM-26)
                function ($attr, $value, $fail) use ($regex, $example) {
                    if (!@preg_match($regex, (string) $value)) {
                        $fail("CT-F08-01 : format invalide. Exemple attendu : {$example}");
                    }
                },
            ],
            'issue_date' => ['required', 'date', 'before_or_equal:today'],
            'validity_start' => ['nullable', 'date'],
            'validity_end' => [
                'required',
                'date',
                'after_or_equal:issue_date',
                function ($attribute, $value, $fail) {
                    $start = $this->input('validity_start') ?: $this->input('issue_date');
                    if ($start && $value) {
                        $days = abs((int) \Carbon\Carbon::parse($start)->diffInDays(\Carbon\Carbon::parse($value), true));
                        if ($days < 14) {
                            $fail('La validité provisoire doit être d\'au moins 14 jours.');
                        }
                    }
                },
            ],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'admin_reference' => ['nullable', 'string', 'max:100'],
            'posted_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        $prm = app(PrmResolver::class);
        return [
            'number.regex' => 'CT-F08-01 : format invalide. Exemple attendu : ' . $prm->registrationNumberExample(),
        ];
    }
}
