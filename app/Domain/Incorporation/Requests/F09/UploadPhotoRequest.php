<?php

namespace App\Domain\Incorporation\Requests\F09;

use App\Domain\Incorporation\Services\PhotoService;
use Illuminate\Foundation\Http\FormRequest;

class UploadPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('photos.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:10240'],
            'step' => ['required', 'string', 'in:' . implode(',', PhotoService::ALLOWED_STEPS_MVP1)],
            'view_type' => ['required', 'string', 'max:50'],
            'reserve_id' => ['nullable', 'uuid', 'exists:delivery_reserves,id'],
            'location_text' => ['nullable', 'string', 'max:255'],
            'gps_coordinates' => ['nullable', 'string', 'max:100'],
            'gps_accuracy' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'step.in' => "En MVP1, seule l'etape 'reception' est autorisee (RG-F09-01).",
            'photo.mimes' => 'Format autorise : jpg, jpeg, png uniquement (RG-F09-06).',
            'photo.max' => 'Taille max 10 Mo (controle final via PRM-11 dans le service).',
        ];
    }
}
