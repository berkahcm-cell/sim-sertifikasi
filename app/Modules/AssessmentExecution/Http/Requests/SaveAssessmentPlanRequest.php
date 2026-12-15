<?php

namespace App\Modules\AssessmentExecution\Http\Requests;

use App\Enums\AssessmentObservationMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAssessmentPlanRequest extends FormRequest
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
            'objectives' => ['required', 'string', 'max:5000'],
            'scope' => ['required', 'string', 'max:5000'],
            'methods' => ['required', 'array', 'min:1'],
            'methods.*' => ['string', Rule::in(AssessmentObservationMethod::values())],
            'instruments' => ['nullable', 'string', 'max:5000'],
            'location' => ['nullable', 'string', 'max:255'],
            'scheduled_at' => ['nullable', 'date'],
            'equipment' => ['nullable', 'string', 'max:5000'],
            'special_needs' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'objectives' => 'tujuan asesmen',
            'scope' => 'ruang lingkup',
            'methods' => 'metode asesmen',
            'scheduled_at' => 'waktu pelaksanaan',
            'special_needs' => 'kebutuhan khusus',
        ];
    }
}
