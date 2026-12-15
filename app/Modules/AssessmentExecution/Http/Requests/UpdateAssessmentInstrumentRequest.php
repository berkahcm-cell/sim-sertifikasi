<?php

namespace App\Modules\AssessmentExecution\Http\Requests;

use App\Enums\AssessmentInstrumentStatus;
use App\Enums\AssessmentInstrumentType;
use App\Enums\AssessmentResponseType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAssessmentInstrumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $sections = $this->input('sections');

        if (! is_array($sections)) {
            return;
        }

        foreach ($sections as $si => $section) {
            foreach (($section['items'] ?? []) as $ii => $item) {
                $options = $item['options'] ?? null;

                if (is_string($options)) {
                    $decoded = json_decode($options, true);
                    $sections[$si]['items'][$ii]['options'] = is_array($decoded)
                        ? $decoded
                        : array_values(array_filter(array_map('trim', explode(',', $options)), fn ($v) => $v !== ''));
                }
            }
        }

        $this->merge(['sections' => $sections]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $instrumentId = $this->route('instrument')?->getKey() ?? $this->route('instrument');

        return [
            'scheme_id' => ['required', 'integer', 'exists:schemes,id'],
            'scheme_version_id' => ['nullable', 'integer', 'exists:scheme_versions,id'],
            'code' => ['required', 'string', 'max:50', Rule::unique('assessment_instruments', 'code')->ignore($instrumentId)],
            'title' => ['required', 'string', 'max:255'],
            'instrument_type' => ['required', Rule::in(AssessmentInstrumentType::values())],
            'version' => ['required', 'string', 'max:20'],
            'status' => ['required', Rule::in(AssessmentInstrumentStatus::values())],
            'description' => ['nullable', 'string', 'max:5000'],
            'method' => ['nullable', 'string', 'max:50'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'effective_date' => ['nullable', 'date'],
            'expired_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'sections' => ['required', 'array', 'min:1'],
            'sections.*.title' => ['required', 'string', 'max:255'],
            'sections.*.description' => ['nullable', 'string', 'max:2000'],
            'sections.*.is_required' => ['nullable', 'boolean'],
            'sections.*.items' => ['required', 'array', 'min:1'],
            'sections.*.items.*.item_code' => ['required', 'string', 'max:50'],
            'sections.*.items.*.question' => ['required', 'string', 'max:5000'],
            'sections.*.items.*.instruction' => ['nullable', 'string', 'max:2000'],
            'sections.*.items.*.response_type' => ['required', Rule::in(AssessmentResponseType::values())],
            'sections.*.items.*.options' => ['nullable', 'array'],
            'sections.*.items.*.options.*' => ['nullable', 'string', 'max:255'],
            'sections.*.items.*.is_required' => ['nullable', 'boolean'],
            'sections.*.items.*.related_competency_unit_id' => ['nullable', 'integer', 'exists:competency_units,id'],
            'sections.*.items.*.related_competency_element_id' => ['nullable', 'integer', 'exists:competency_elements,id'],
            'sections.*.items.*.related_performance_criteria_id' => ['nullable', 'integer', 'exists:performance_criteria,id'],
        ];
    }
}
