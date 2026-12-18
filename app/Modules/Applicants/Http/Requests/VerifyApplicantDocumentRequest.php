<?php

namespace App\Modules\Applicants\Http\Requests;

use App\Modules\ApplicantManagement\Models\Applicant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyApplicantDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $applicant = $this->route('applicant');

        return $applicant instanceof Applicant
            && ($this->user()?->can('manageDocumentsAsAdmin', $applicant) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'verification_status' => ['required', Rule::in(['pending', 'verified', 'rejected'])],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'verification_status' => 'status verifikasi',
            'notes' => 'catatan verifikasi',
        ];
    }
}
