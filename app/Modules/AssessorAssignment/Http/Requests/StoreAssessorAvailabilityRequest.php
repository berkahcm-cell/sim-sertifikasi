<?php

namespace App\Modules\AssessorAssignment\Http\Requests;

use App\Enums\AssessorAvailabilityStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssessorAvailabilityRequest extends FormRequest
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
            'assessor_id' => ['required', 'integer', 'exists:assessors,id'],
            'availability_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after:start_time'],
            'status' => ['required', Rule::in(AssessorAvailabilityStatus::values())],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'assessor_id.required' => 'Asesor wajib dipilih.',
            'availability_date.required' => 'Tanggal ketersediaan wajib diisi.',
            'status.required' => 'Status ketersediaan wajib dipilih.',
            'end_time.after' => 'Waktu selesai harus setelah waktu mulai.',
        ];
    }
}
