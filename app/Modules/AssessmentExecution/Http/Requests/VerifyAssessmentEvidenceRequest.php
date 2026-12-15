<?php

namespace App\Modules\AssessmentExecution\Http\Requests;

use App\Enums\AssessmentEvidenceVerificationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyAssessmentEvidenceRequest extends FormRequest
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
            'verification_status' => ['required', Rule::in(AssessmentEvidenceVerificationStatus::values())],
        ];
    }
}
