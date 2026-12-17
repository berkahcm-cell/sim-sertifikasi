<?php

namespace App\Modules\AssessmentResults\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReviewAssessmentResultRequest extends FormRequest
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
            'review_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
