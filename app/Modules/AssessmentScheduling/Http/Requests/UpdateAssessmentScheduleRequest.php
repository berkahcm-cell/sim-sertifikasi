<?php

namespace App\Modules\AssessmentScheduling\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAssessmentScheduleRequest extends FormRequest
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
            'title' => ['nullable', 'string', 'max:255'],
            'scheme_id' => ['required', 'integer', 'exists:schemes,id'],
            'scheme_version_id' => ['nullable', 'integer', 'exists:scheme_versions,id'],
            'mitra_id' => ['required', 'integer', 'exists:mitras,id'],
            'tuk_id' => ['required', 'integer', 'exists:tuks,id'],
            'assessment_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:assessment_date'],
            'participant_capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'room_name' => ['nullable', 'string', 'max:255'],
            'mode' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
