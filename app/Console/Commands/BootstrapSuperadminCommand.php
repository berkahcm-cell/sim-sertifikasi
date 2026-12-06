<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Rbac\PermissionCatalog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class BootstrapSuperadminCommand extends Command
{
    protected $signature = 'app:bootstrap-superadmin
        {--name= : Nama lengkap Superadmin}
        {--email= : Email Superadmin}
        {--username= : Username opsional}
        {--password= : Password (disarankan menggunakan prompt interaktif)}';

    protected $description = 'Membuat akun Superadmin pertama secara aman tanpa seeder password default.';

    public function handle(): int
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (PermissionCatalog::all() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $superadminRole = Role::findOrCreate(UserRole::Superadmin->value, 'web');
        $superadminRole->syncPermissions(PermissionCatalog::all());

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $name = $this->option('name') ?: $this->ask('Nama lengkap Superadmin');
        $email = $this->option('email') ?: $this->ask('Email Superadmin');
        $username = $this->option('username') ?: $this->ask('Username (opsional, kosongkan untuk lewati)', '');
        $password = $this->option('password') ?: $this->secret('Password (min. 12 karakter, huruf besar/kecil, angka)');
        $confirmation = $this->option('password') ? $password : $this->secret('Ulangi password');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'username' => $username ?: null,
            'password' => $password,
            'password_confirmation' => $confirmation,
        ], [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'username' => ['nullable', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'password' => ['required', 'confirmed', Password::min(12)->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'username' => $username ?: null,
            'password' => $password,
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $user->assignRole(UserRole::Superadmin->value);

        $this->info("Superadmin {$user->email} berhasil dibuat.");
        $this->warn('Jangan menyimpan password pada Git atau dokumentasi publik.');

        return self::SUCCESS;
    }
}
