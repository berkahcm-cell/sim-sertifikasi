<?php

namespace App\Modules\Registration\Http\Requests;

use App\Modules\Registration\Services\AdministrativeVerificationService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyRegistrationAdministrationRequest extends FormRequest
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
            'decision' => ['required', Rule::in([
                AdministrativeVerificationService::DECISION_APPROVE,
                AdministrativeVerificationService::DECISION_REVISION,
                AdministrativeVerificationService::DECISION_REJECT,
            ])],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
                'required_if:decision,'.AdministrativeVerificationService::DECISION_REVISION.','.AdministrativeVerificationService::DECISION_REJECT,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'decision' => 'keputusan verifikasi administrasi',
            'notes' => 'catatan verifikasi administrasi',
        ];
    }

    public function decision(): string
    {
        return (string) $this->validated('decision');
    }
}
