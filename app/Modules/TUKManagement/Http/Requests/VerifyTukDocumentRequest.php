<?php

namespace App\Modules\TUKManagement\Http\Requests;

use App\Enums\DocumentStatus;
use App\Modules\TUKManagement\Models\Tuk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyTukDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Tuk $tuk */
        $tuk = $this->route('tuk');

        return $this->user()?->can('manageDocuments', $tuk) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'verification_status' => ['required', Rule::in(DocumentStatus::values())],
            'verification_notes' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn (): bool => in_array($this->input('verification_status'), [
                    DocumentStatus::Invalid->value,
                    DocumentStatus::NeedsRevision->value,
                ], true)),
            ],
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
