<?php

namespace App\Modules\AssessmentExecution\Http\Requests;

use App\Enums\AssessmentEvidenceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessmentEvidenceRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'evidence_type' => ['required', Rule::in(AssessmentEvidenceType::values())],
            'description' => ['nullable', 'string', 'max:5000'],
            'source' => ['nullable', 'string', 'max:120'],
            'competency_unit_id' => ['nullable', 'integer', 'exists:competency_units,id'],
            'competency_element_id' => ['nullable', 'integer', 'exists:competency_elements,id'],
            'performance_criteria_id' => ['nullable', 'integer', 'exists:performance_criteria,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
