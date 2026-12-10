<?php

namespace App\Domain\Incorporation\Requests\F04;

use Illuminate\Foundation\Http\FormRequest;

class StoreSourcingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('sourcing.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'program_line_id' => ['required', 'uuid', 'exists:program_lines,id'],
            'comparison_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
