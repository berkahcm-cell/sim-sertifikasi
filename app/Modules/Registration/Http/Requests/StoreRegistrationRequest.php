<?php

namespace App\Modules\Registration\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRegistrationRequest extends FormRequest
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
            'scheme_id' => ['required', 'integer', 'exists:schemes,id'],
            'mitra_id' => ['required', 'integer', 'exists:mitras,id'],
            'tuk_id' => ['required', 'integer', 'exists:tuks,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'scheme_id' => 'skema sertifikasi',
            'mitra_id' => 'mitra',
            'tuk_id' => 'TUK',
            'notes' => 'catatan',
        ];
    }
}
