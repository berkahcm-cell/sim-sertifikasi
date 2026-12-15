<?php

namespace App\Modules\AssessmentExecution\Http\Requests;

use App\Enums\AssessmentCriterionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessmentCriterionRequest extends FormRequest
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
            'assessment_status' => ['required', Rule::in(AssessmentCriterionStatus::values())],
            'observation_notes' => ['nullable', 'string', 'max:5000'],
            'assessor_notes' => ['nullable', 'string', 'max:5000'],
            'evidence_summary' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
