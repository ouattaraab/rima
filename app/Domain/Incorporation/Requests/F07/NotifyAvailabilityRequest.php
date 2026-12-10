<?php

namespace App\Domain\Incorporation\Requests\F07;

use Illuminate\Foundation\Http\FormRequest;

class NotifyAvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('delivery.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'program_line_id' => ['required', 'uuid', 'exists:program_lines,id'],
            'availability_notified_date' => ['required', 'date'],
        ];
    }
}
