<?php

namespace App\Modules\Registration\Http\Requests;

use App\Enums\DocumentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyApl01DocumentRequest extends FormRequest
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
            'status' => ['required', Rule::in([
                DocumentStatus::Valid->value,
                DocumentStatus::Invalid->value,
                DocumentStatus::NeedsRevision->value,
            ])],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:status,'.DocumentStatus::Invalid->value.','.DocumentStatus::NeedsRevision->value,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'status' => 'status dokumen',
            'notes' => 'catatan verifikasi dokumen',
        ];
    }

    public function targetStatus(): DocumentStatus
    {
        return DocumentStatus::from($this->validated('status'));
    }
}
