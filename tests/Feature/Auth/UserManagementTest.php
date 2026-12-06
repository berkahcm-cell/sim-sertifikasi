<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\TUKManagement\Models\Tuk;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacSeeder::class);
    }

    public function test_guest_cannot_access_user_management(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
    }

    public function test_unauthorized_role_cannot_access_user_management(): void
    {
        $user = User::factory()->withRole(UserRole::Asesi)->create();

        $this->actingAs($user)->get(route('users.index'))->assertForbidden();
    }

    public function test_superadmin_can_open_create_and_edit_forms(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $target = User::factory()->withRole(UserRole::Asesi)->create();

        $this->actingAs($admin)
            ->get(route('users.create'))
            ->assertOk()
            ->assertSee('Tambah Pengguna')
            ->assertSee('Konfirmasi password');

        $this->actingAs($admin)
            ->get(route('users.edit', $target))
            ->assertOk()
            ->assertSee('Edit Pengguna')
            ->assertSee($target->email);
    }

    public function test_superadmin_can_view_user_list_with_filters(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $target = User::factory()->withRole(UserRole::Asesor)->create(['name' => 'Asesor Dicari']);

        $this->actingAs($admin)
            ->get(route('users.index', ['search' => 'Asesor Dicari', 'role' => UserRole::Asesor->value]))
            ->assertOk()
            ->assertSee('Asesor Dicari')
            ->assertDontSee('Tidak ada pengguna yang sesuai');
    }

    public function test_superadmin_can_create_a_user_with_role_and_hashed_password(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Pengguna Baru',
                'email' => 'baru@example.test',
                'username' => 'pengguna_baru',
                'phone' => '0812000000',
                'role' => UserRole::Asesor->value,
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
                'is_active' => 1,
            ])
            ->assertRedirect();

        $user = User::query()->where('email', 'baru@example.test')->firstOrFail();

        $this->assertTrue(Hash::check('Secret123!', $user->password));
        $this->assertTrue($user->hasRole(UserRole::Asesor->value));
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.created', 'entity_id' => $user->id]);
    }

    public function test_user_email_and_username_must_be_unique(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        User::factory()->create(['email' => 'dipakai@example.test', 'username' => 'dipakai']);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Duplikat',
                'email' => 'dipakai@example.test',
                'username' => 'dipakai',
                'role' => UserRole::Asesi->value,
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
            ])
            ->assertSessionHasErrors(['email', 'username']);
    }

    public function test_admin_mitra_requires_a_mitra(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Admin Mitra',
                'email' => 'mitra@example.test',
                'role' => UserRole::AdminMitra->value,
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
            ])
            ->assertSessionHasErrors('mitra_id');
    }

    public function test_admin_tuk_requires_a_tuk_and_derives_mitra(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $tuk = Tuk::factory()->create();

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Admin TUK',
                'email' => 'tuk@example.test',
                'role' => UserRole::AdminTuk->value,
                'tuk_id' => $tuk->id,
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
            ])
            ->assertRedirect();

        $user = User::query()->where('email', 'tuk@example.test')->firstOrFail();

        $this->assertSame($tuk->id, $user->tuk_id);
        $this->assertSame($tuk->mitra_id, $user->mitra_id);
    }

    public function test_admin_can_update_user_and_role_change_is_audited(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $target = User::factory()->withRole(UserRole::Asesi)->create();

        $this->actingAs($admin)
            ->put(route('users.update', $target), [
                'name' => 'Nama Diubah',
                'email' => $target->email,
                'role' => UserRole::Asesor->value,
            ])
            ->assertRedirect(route('users.show', $target));

        $target->refresh();
        $this->assertSame('Nama Diubah', $target->name);
        $this->assertTrue($target->hasRole(UserRole::Asesor->value));

        $log = AuditLog::query()->where('action', 'user.updated')->latest('id')->firstOrFail();
        $this->assertSame(UserRole::Asesi->value, $log->old_values['role']);
        $this->assertSame(UserRole::Asesor->value, $log->new_values['role']);
    }

    public function test_user_cannot_deactivate_own_account(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($admin)
            ->patch(route('users.status', $admin), ['is_active' => 0])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_lsp_cannot_deactivate_a_superadmin(): void
    {
        $actor = User::factory()->withRole(UserRole::AdminLsp)->create();
        $superadmin = User::factory()->withRole(UserRole::Superadmin)->create();

        $this->actingAs($actor)
            ->patch(route('users.status', $superadmin), ['is_active' => 0])
            ->assertForbidden();

        $this->assertTrue($superadmin->fresh()->is_active);
    }

    public function test_admin_lsp_cannot_assign_superadmin_role(): void
    {
        $actor = User::factory()->withRole(UserRole::AdminLsp)->create();

        $this->actingAs($actor)
            ->post(route('users.store'), [
                'name' => 'Superadmin Palsu',
                'email' => 'palsu@example.test',
                'role' => UserRole::Superadmin->value,
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
            ])
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'palsu@example.test']);
    }

    public function test_admin_can_deactivate_user_and_that_user_cannot_login(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $target = User::factory()->withRole(UserRole::Asesi)->create([
            'password' => Hash::make('Secret123!'),
        ]);

        $this->actingAs($admin)
            ->patch(route('users.status', $target), ['is_active' => 0])
            ->assertSessionHasNoErrors();

        $this->assertFalse($target->fresh()->is_active);

        auth()->logout();

        $this->post(route('login.store'), [
            'login' => $target->email,
            'password' => 'Secret123!',
        ])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_user_detail_shows_login_history_for_authorized_role(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $target = User::factory()->withRole(UserRole::Asesi)->create();
        $target->loginLogs()->create([
            'email_attempted' => $target->email,
            'status' => 'success',
            'ip_address' => '127.0.0.1',
            'logged_in_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('users.show', $target))
            ->assertOk()
            ->assertSee('Riwayat Login')
            ->assertSee('127.0.0.1');
    }

    public function test_mitra_and_tuk_consistency_is_validated(): void
    {
        $admin = User::factory()->withRole(UserRole::Superadmin)->create();
        $mitra = Mitra::factory()->create();
        $otherMitra = Mitra::factory()->create();
        $tuk = Tuk::factory()->create(['mitra_id' => $otherMitra->id]);

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Tidak Konsisten',
                'email' => 'konsisten@example.test',
                'role' => UserRole::AdminTuk->value,
                'mitra_id' => $mitra->id,
                'tuk_id' => $tuk->id,
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
            ])
            ->assertSessionHasErrors('tuk_id');
    }
}
