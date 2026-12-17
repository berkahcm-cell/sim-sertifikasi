<?php

namespace App\Modules\CertificationDecisions\Http\Requests;

use App\Enums\CertificationDecisionStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DecideCertificationDecisionRequest extends FormRequest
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
            'decision_status' => ['required', Rule::in(array_keys(CertificationDecisionStatus::finalOptions()))],
            'decision_reason' => ['required', 'string', 'min:10', 'max:5000'],
            'decision_notes' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'effective_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'decision_status' => 'status keputusan',
            'decision_reason' => 'alasan keputusan',
            'decision_notes' => 'catatan keputusan',
            'effective_date' => 'tanggal berlaku',
            'expiry_date' => 'tanggal kedaluwarsa',
        ];
    }
}
