<?php

namespace App\Domain\Incorporation\Requests\F09;

use App\Domain\Incorporation\Services\PhotoService;
use Illuminate\Foundation\Http\FormRequest;

class BatchUploadPhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('photos.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'step' => ['required', 'string', 'in:' . implode(',', PhotoService::ALLOWED_STEPS_MVP1)],
            'photos' => ['required', 'array', 'min:1', 'max:20'],
            'photos.*.file' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:10240'],
            'photos.*.view_type' => ['required', 'string', 'max:50'],
            'photos.*.reserve_id' => ['nullable', 'uuid', 'exists:delivery_reserves,id'],
            'photos.*.comment' => ['nullable', 'string', 'max:1000'],
            'location_text' => ['nullable', 'string', 'max:255'],
            'gps_coordinates' => ['nullable', 'string', 'max:100'],
            'gps_accuracy' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
        ];
    }

    public function messages(): array
    {
        return [
            'step.in' => "En MVP1, seule l'etape 'reception' est autorisee (RG-F09-01).",
            'photos.max' => 'Maximum 20 photos par batch.',
        ];
    }
}
