<?php

namespace App\Modules\AssessmentExecution\Http\Requests;

use App\Enums\AssessmentEvidenceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssessmentEvidenceRequest extends FormRequest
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
        $maxKb = (int) config('sim_serti.assessment_evidence_max_kb', 5120);
        $mimes = (string) config('sim_serti.assessment_evidence_mimes', 'pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,txt');

        return [
            'title' => ['required', 'string', 'max:255'],
            'evidence_type' => ['required', Rule::in(AssessmentEvidenceType::values())],
            'description' => ['nullable', 'string', 'max:5000'],
            'source' => ['nullable', 'string', 'max:120'],
            'collected_at' => ['nullable', 'date'],
            'competency_unit_id' => ['nullable', 'integer', 'exists:competency_units,id'],
            'competency_element_id' => ['nullable', 'integer', 'exists:competency_elements,id'],
            'performance_criteria_id' => ['nullable', 'integer', 'exists:performance_criteria,id'],
            'assessment_instrument_id' => ['nullable', 'integer', 'exists:assessment_instruments,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'content' => ['nullable', 'string', 'max:10000'],
            'file' => ['nullable', 'file', 'max:'.$maxKb, 'mimes:'.$mimes],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'evidence_type' => 'jenis bukti',
            'collected_at' => 'waktu pengumpulan',
            'performance_criteria_id' => 'KUK',
            'competency_unit_id' => 'unit kompetensi',
        ];
    }
}
