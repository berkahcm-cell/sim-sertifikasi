<?php

namespace App\Modules\Certificates\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApproveCertificateReplacementRequest extends FormRequest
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
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['review_notes' => 'catatan persetujuan'];
    }
}
