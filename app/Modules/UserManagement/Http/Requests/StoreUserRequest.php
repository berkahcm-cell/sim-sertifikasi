<?php

namespace App\Modules\UserManagement\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\TUKManagement\Models\Tuk;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'username' => ['nullable', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(UserRole::values())],
            'mitra_id' => ['nullable', 'integer', Rule::exists('mitras', 'id')],
            'tuk_id' => ['nullable', 'integer', Rule::exists('tuks', 'id')],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'username' => 'username',
            'email' => 'email',
            'phone' => 'nomor telepon',
            'role' => 'role',
            'mitra_id' => 'mitra',
            'tuk_id' => 'TUK',
            'password' => 'password',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => $this->filled('username') ? trim((string) $this->input('username')) : null,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function ($validator): void {
                $role = UserRole::tryFrom((string) $this->input('role'));

                if (! $role) {
                    return;
                }

                if ($role->requiresMitra() && ! $this->filled('mitra_id')) {
                    $validator->errors()->add('mitra_id', 'Role Admin Mitra wajib dihubungkan dengan mitra.');
                }

                if ($role->requiresTuk() && ! $this->filled('tuk_id')) {
                    $validator->errors()->add('tuk_id', 'Role Admin TUK wajib dihubungkan dengan TUK.');
                }

                $actor = $this->user();

                if (! $actor?->can('users.assign_role')) {
                    $validator->errors()->add('role', 'Anda tidak memiliki kewenangan memberikan role.');
                }

                if ($role === UserRole::Superadmin && ! $actor?->isSuperadmin()) {
                    $validator->errors()->add('role', 'Hanya Superadmin yang boleh memberikan role Superadmin.');
                }

                if ($this->filled('tuk_id') && $this->filled('mitra_id')) {
                    $tuk = Tuk::query()->find($this->input('tuk_id'));

                    if ($tuk && $tuk->mitra_id !== null && (int) $tuk->mitra_id !== (int) $this->input('mitra_id')) {
                        $validator->errors()->add('tuk_id', 'TUK yang dipilih tidak berada di bawah mitra yang dipilih.');
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validated($key = null, $default = null): mixed
    {
        $data = parent::validated($key, $default);

        if (is_array($data) && empty($data['mitra_id']) && ! empty($data['tuk_id'])) {
            $data['mitra_id'] = Tuk::query()
                ->find($data['tuk_id'])?->mitra_id;
        }

        return $data;
    }
}
