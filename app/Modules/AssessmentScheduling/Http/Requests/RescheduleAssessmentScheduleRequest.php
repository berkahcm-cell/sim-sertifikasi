<?php

namespace App\Modules\AssessmentScheduling\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RescheduleAssessmentScheduleRequest extends FormRequest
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
            'assessment_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:assessment_date'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'room_name' => ['nullable', 'string', 'max:255'],
            'participant_capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'assessment_date' => 'tanggal asesmen baru',
            'start_time' => 'waktu mulai baru',
            'end_time' => 'waktu selesai baru',
            'reason' => 'alasan penjadwalan ulang',
        ];
    }
}
