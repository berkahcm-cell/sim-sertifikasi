<?php

namespace App\Modules\AssessmentResults\Http\Requests;

use App\Enums\AssessorRecommendationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitAssessorRecommendationRequest extends FormRequest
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
            'recommendation' => ['required', Rule::in([
                AssessorRecommendationStatus::Competent->value,
                AssessorRecommendationStatus::NotYetCompetent->value,
            ])],
            'summary' => ['required', 'string', 'min:20', 'max:5000'],
            'justification' => ['required', 'string', 'min:20', 'max:5000'],
            'special_notes' => ['nullable', 'string', 'max:5000'],
            'confirmed' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'recommendation.required' => 'Rekomendasi asesor wajib dipilih.',
            'recommendation.in' => 'Rekomendasi harus Kompeten atau Belum Kompeten.',
            'summary.required' => 'Ringkasan hasil asesmen wajib diisi.',
            'summary.min' => 'Ringkasan hasil asesmen minimal 20 karakter.',
            'justification.required' => 'Justifikasi profesional asesor wajib diisi.',
            'justification.min' => 'Justifikasi profesional asesor minimal 20 karakter.',
        ];
    }
}
