<?php

namespace App\Modules\Certificates\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectCertificateReplacementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('review_notes') && $this->filled('reason')) {
            $this->merge(['review_notes' => $this->input('reason')]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'review_notes' => ['required', 'string', 'min:10', 'max:2000'],
            'reason' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['review_notes' => 'catatan penolakan'];
    }
}
