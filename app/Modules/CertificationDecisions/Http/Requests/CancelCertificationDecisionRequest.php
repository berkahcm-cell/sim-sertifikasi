<?php

namespace App\Modules\CertificationDecisions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelCertificationDecisionRequest extends FormRequest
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
        $required = (bool) config('sim_serti.certification_decision_cancellation_requires_reason', true);

        return [
            'reason' => [$required ? 'required' : 'nullable', 'string', 'max:5000', $required ? 'min:10' : 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => 'alasan pembatalan'];
    }
}
