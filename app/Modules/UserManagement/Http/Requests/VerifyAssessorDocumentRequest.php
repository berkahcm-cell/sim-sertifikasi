<?php

namespace App\Modules\UserManagement\Http\Requests;

use App\Enums\DocumentStatus;
use App\Modules\UserManagement\Models\Assessor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyAssessorDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Assessor $assessor */
        $assessor = $this->route('assessor');

        return $this->user()?->can('manageDocuments', $assessor) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'verification_status' => ['required', Rule::in(DocumentStatus::values())],
            'verification_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'verification_status' => 'status verifikasi',
            'verification_notes' => 'catatan verifikasi',
        ];
    }
}
