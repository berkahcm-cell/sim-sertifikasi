<?php

namespace App\Modules\SchemeManagement\Http\Requests;

use App\Enums\SchemeStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeSchemeStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(SchemeStatus::values())],
            'reason' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn (): bool => in_array($this->input('status'), [
                    SchemeStatus::NeedsRevision->value,
                    SchemeStatus::Suspended->value,
                    SchemeStatus::Inactive->value,
                    SchemeStatus::Expired->value,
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
            'status' => 'status',
            'reason' => 'alasan perubahan status',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reason' => $this->filled('reason') ? trim((string) $this->input('reason')) : null,
        ]);
    }
}
