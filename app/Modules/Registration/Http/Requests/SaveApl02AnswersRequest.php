<?php

namespace App\Modules\Registration\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveApl02AnswersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Draf boleh disimpan sebagian. Format tetap divalidasi agar data kotor
     * tidak masuk ke jawaban APL-02.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $options = array_keys((array) config('sim_serti.apl02_self_assessment_options', ['K', 'BK']));

        return [
            'answers' => ['required', 'array'],
            'answers.*.performance_criteria_id' => ['required', 'integer', 'exists:performance_criteria,id'],
            'answers.*.self_assessment' => ['nullable', Rule::in($options)],
            'answers.*.evidence_description' => ['nullable', 'string', 'max:4000'],
            'answers.*.experience_reference' => ['nullable', 'string', 'max:2000'],
            'answers.*.applicant_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'answers' => 'jawaban asesmen mandiri',
            'answers.*.performance_criteria_id' => 'KUK',
            'answers.*.self_assessment' => 'penilaian mandiri',
            'answers.*.evidence_description' => 'keterangan bukti',
            'answers.*.experience_reference' => 'referensi pengalaman',
            'answers.*.applicant_notes' => 'catatan Asesi',
        ];
    }
}
