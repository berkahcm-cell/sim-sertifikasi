<?php

namespace App\Modules\Applicants\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectApplicantRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $applicant = $this->route('applicant');

        return $applicant !== null
            && ($this->user()?->can('rejectRevision', $applicant) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'reason' => 'alasan revisi',
        ];
    }
}
