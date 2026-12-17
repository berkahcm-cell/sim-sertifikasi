<?php

namespace App\Modules\CertificationDecisions\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeferCertificationDecisionRequest extends FormRequest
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
            'reason' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['reason' => 'alasan penundaan'];
    }
}
