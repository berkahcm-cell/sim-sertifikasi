<?php

namespace App\Modules\AssessmentResults\Http\Requests;

use App\Enums\CompetencyResult;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAssessmentResultDetailsRequest extends FormRequest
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
            'details' => ['required', 'array', 'min:1'],
            'details.*.detail_id' => ['required', 'integer', 'exists:assessment_result_details,id'],
            'details.*.result' => ['required', Rule::in(CompetencyResult::values())],
            'details.*.justification' => ['nullable', 'string', 'max:5000'],
            'details.*.evidence_summary' => ['nullable', 'string', 'max:5000'],
            'details.*.assessor_notes' => ['nullable', 'string', 'max:5000'],
            'details.*.assessment_method' => ['nullable', 'string', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'details.*.result' => 'hasil K/BK',
            'details.*.justification' => 'justifikasi',
            'details.*.evidence_summary' => 'ringkasan bukti',
            'details.*.assessment_method' => 'metode asesmen',
        ];
    }
}
