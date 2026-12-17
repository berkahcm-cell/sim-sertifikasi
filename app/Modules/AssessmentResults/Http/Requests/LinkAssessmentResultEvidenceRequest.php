<?php

namespace App\Modules\AssessmentResults\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LinkAssessmentResultEvidenceRequest extends FormRequest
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
            'assessment_evidence_id' => ['required', 'integer', 'exists:assessment_evidences,id'],
            'detail_ids' => ['required', 'array', 'min:1'],
            'detail_ids.*' => ['integer', 'exists:assessment_result_details,id'],
            'relevance_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'assessment_evidence_id' => 'bukti asesmen',
            'detail_ids' => 'KUK',
            'relevance_notes' => 'catatan relevansi',
        ];
    }
}
