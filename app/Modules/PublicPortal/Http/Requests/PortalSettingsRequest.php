<?php

namespace App\Modules\PublicPortal\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PortalSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ongoing_publication' => ['nullable', 'boolean'],
            'registration_enabled' => ['nullable', 'boolean'],
        ];
    }
}
