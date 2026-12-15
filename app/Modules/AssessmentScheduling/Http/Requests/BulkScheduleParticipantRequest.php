<?php

namespace App\Modules\AssessmentScheduling\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BulkScheduleParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'registration_ids' => ['required', 'array', 'min:1', 'max:100'],
            'registration_ids.*' => ['required', 'integer', 'distinct', 'exists:registrations,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['registration_ids' => 'daftar pendaftaran peserta'];
    }
}
