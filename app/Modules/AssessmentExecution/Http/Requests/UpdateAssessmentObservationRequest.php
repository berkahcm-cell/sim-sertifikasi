<?php

namespace App\Modules\AssessmentExecution\Http\Requests;

use App\Enums\AssessmentObservationMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessmentObservationRequest extends FormRequest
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
            'method' => ['required', Rule::in(AssessmentObservationMethod::values())],
            'observed_at' => ['required', 'date'],
            'activity' => ['nullable', 'string', 'max:5000'],
            'conditions' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'applicant_response' => ['nullable', 'string', 'max:5000'],
            'performance_criteria_id' => ['nullable', 'integer', 'exists:performance_criteria,id'],
            'evidence_id' => ['nullable', 'integer', 'exists:assessment_evidences,id'],
        ];
    }
}
