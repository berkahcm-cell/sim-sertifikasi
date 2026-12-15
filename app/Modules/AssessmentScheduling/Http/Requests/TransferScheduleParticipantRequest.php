<?php

namespace App\Modules\AssessmentScheduling\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransferScheduleParticipantRequest extends FormRequest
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
            'target_schedule_id' => ['required', 'integer', 'exists:assessment_schedules,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'target_schedule_id' => 'jadwal tujuan',
            'reason' => 'alasan pemindahan',
        ];
    }
}
