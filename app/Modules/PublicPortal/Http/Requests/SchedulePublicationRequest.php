<?php

namespace App\Modules\PublicPortal\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SchedulePublicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'is_public' => ['nullable', 'boolean'],
            'public_published_at' => ['nullable', 'date'],
            'show_schedule_number_public' => ['nullable', 'boolean'],
            'show_mitra_public' => ['nullable', 'boolean'],
            'show_assessor_public' => ['nullable', 'boolean'],
        ];
    }
}
