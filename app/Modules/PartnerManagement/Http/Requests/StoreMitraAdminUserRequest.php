<?php

namespace App\Modules\PartnerManagement\Http\Requests;

use App\Modules\PartnerManagement\Models\Mitra;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMitraAdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Mitra $mitra */
        $mitra = $this->route('mitra');

        return $this->user()?->can('manageAdminUsers', $mitra) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'regex:/^[0-9+\-()\s.]{6,30}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'email' => 'email',
            'phone' => 'telepon',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => $this->filled('email') ? strtolower(trim((string) $this->input('email'))) : null,
        ]);
    }
}
