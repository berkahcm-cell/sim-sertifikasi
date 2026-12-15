<?php

namespace App\Modules\AssessmentScheduling\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssessmentScheduleRequest extends FormRequest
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
            'assessment_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:assessment_date'],
            'participant_capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'location_name' => ['nullable', 'string', 'max:255'],
            'room_name' => ['nullable', 'string', 'max:255'],
            'mode' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'scheme_id' => 'skema sertifikasi',
            'scheme_version_id' => 'versi skema',
            'mitra_id' => 'Mitra',
            'tuk_id' => 'TUK',
            'assessment_date' => 'tanggal asesmen',
            'start_time' => 'waktu mulai',
            'end_time' => 'waktu selesai',
            'registration_deadline' => 'batas pendaftaran',
            'participant_capacity' => 'kapasitas peserta',
            'location_name' => 'lokasi',
            'room_name' => 'ruang',
        ];
    }
}
