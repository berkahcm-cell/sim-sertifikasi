<?php

namespace Tests\Feature\BackupRestore;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\RestoreStatus;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\RestoreHistory;
use App\Modules\BackupRestore\Services\BackupEncryptionService;
use App\Modules\BackupRestore\Services\BackupNotificationService;
use App\Modules\BackupRestore\Services\BackupService;
use App\Modules\BackupRestore\Services\BackupStorageService;
use App\Modules\BackupRestore\Services\BackupVerifierService;
use App\Modules\BackupRestore\Services\DatabaseBackupService;
use App\Modules\BackupRestore\Services\FileBackupService;
use App\Modules\BackupRestore\Services\RestoreService;
use App\Modules\UserManagement\Services\AuditLogService;
use App\Support\Rbac\PermissionCatalog;
use App\Support\Rbac\RolePermissionMatrix;
use Illuminate\Support\Facades\Gate;

class BackupAccessSecurityTest extends BackupRestoreTestCase
{
    public function test_permission_catalog_matrix_and_role_restrictions(): void
    {
        $permissions = PermissionCatalog::all();
        $backupPermissions = array_values(array_filter(
            $permissions,
            static fn (string $permission): bool => str_starts_with($permission, 'backup.'),
        ));

        $this->assertCount(16, $backupPermissions);
        $expectedPermissions = [
            'backup.view',
            'backup.create',
            'backup.create_database',
            'backup.create_files',
            'backup.create_full',
            'backup.download',
            'backup.verify',
            'backup.delete',
            'backup.manage_schedule',
            'backup.manage_retention',
            'backup.manage_storage',
            'backup.restore_database',
            'backup.restore_files',
            'backup.restore_full',
            'backup.view_history',
            'backup.manage',
        ];
        $this->assertEqualsCanonicalizing($expectedPermissions, $backupPermissions);

        $super = RolePermissionMatrix::forRole(UserRole::Superadmin->value);
        foreach ($backupPermissions as $permission) {
            $this->assertContains($permission, $super);
        }

        $adminLsp = RolePermissionMatrix::forRole(UserRole::AdminLsp->value);
        foreach (['backup.view', 'backup.view_history'] as $permission) {
            $this->assertContains($permission, $adminLsp);
        }
        foreach (array_diff($expectedPermissions, ['backup.view', 'backup.view_history']) as $permission) {
            $this->assertNotContains($permission, $adminLsp);
        }

        $direktur = RolePermissionMatrix::forRole(UserRole::Direktur->value);
        foreach (['backup.view', 'backup.view_history'] as $permission) {
            $this->assertContains($permission, $direktur);
        }
        foreach (array_diff($expectedPermissions, ['backup.view', 'backup.view_history']) as $permission) {
            $this->assertNotContains($permission, $direktur);
        }

        foreach ([UserRole::AdminMitra, UserRole::AdminTuk, UserRole::Asesor, UserRole::Asesi] as $role) {
            $matrix = RolePermissionMatrix::forRole($role->value);
            foreach ($backupPermissions as $permission) {
                $this->assertNotContains($permission, $matrix, "Role {$role->value} tidak boleh memiliki {$permission}.");
            }
        }

        $this->assertTrue(Gate::forUser($this->superadmin)->allows('restore', BackupRecord::class));
        $this->assertFalse(Gate::forUser($this->adminLsp)->allows('restore', BackupRecord::class));
        $this->assertFalse(Gate::forUser($this->direktur)->allows('restore', BackupRecord::class));

        // Tamu diarahkan ke login.
        auth()->logout();
        $this->get(route('admin.backup-restore.dashboard'))->assertRedirect(route('login'));

        // Superadmin dapat membuka seluruh layar (9 layar).
        $this->actingAs($this->superadmin)->get(route('admin.backup-restore.dashboard'))->assertOk()
            ->assertSee('Dashboard Backup & Restore')
            ->assertSee('Backup Terakhir')
            ->assertSee('Status Penyimpanan Backup');
        $this->actingAs($this->superadmin)->get(route('admin.backup-restore.create'))->assertOk()
            ->assertSee('Buat Backup Baru');
        $this->actingAs($this->superadmin)->get(route('admin.backup-restore.history.index'))->assertOk()
            ->assertSee('Riwayat Backup');
        $this->actingAs($this->superadmin)->get(route('admin.backup-restore.schedules.index'))->assertOk()
            ->assertSee('Jadwal Backup Otomatis')
            ->assertSee('Backup Database Harian')
            ->assertSee('Full Backup Mingguan')
            ->assertSee('Full Backup Bulanan');
        $this->actingAs($this->superadmin)->get(route('admin.backup-restore.restore.index'))->assertOk()
            ->assertSee('Restore Data');
        $this->actingAs($this->superadmin)->get(route('admin.backup-restore.verify.index'))->assertOk()
            ->assertSee('Verifikasi Backup');
        $this->actingAs($this->superadmin)->get(route('admin.backup-restore.retention.index'))->assertOk()
            ->assertSee('Pengaturan Retensi Backup');
        $this->actingAs($this->superadmin)->get(route('admin.backup-restore.restore-history.index'))->assertOk()
            ->assertSee('Riwayat Restore');
        $this->actingAs($this->superadmin)->get(route('admin.backup-restore.storage.index'))->assertOk()
            ->assertSee('Pengaturan Penyimpanan Backup');

        // Menu sidebar muncul sesuai permission.
        $this->actingAs($this->superadmin)->get(route('admin.backup-restore.dashboard'))
            ->assertSee('Backup &amp; Restore', false)
            ->assertSee(route('admin.backup-restore.dashboard'));

        // Admin LSP: hanya monitoring (lihat dashboard dan riwayat).
        $createdRecord = $this->runBackup('database');
        $this->actingAs($this->adminLsp)->get(route('admin.backup-restore.dashboard'))->assertOk();
        $this->actingAs($this->adminLsp)->get(route('admin.backup-restore.history.index'))->assertOk();
        $this->actingAs($this->adminLsp)->get(route('admin.backup-restore.history.show', $createdRecord))->assertOk();
        $this->actingAs($this->adminLsp)->get(route('admin.backup-restore.create'))->assertForbidden();
        $this->actingAs($this->adminLsp)->post(route('admin.backup-restore.store'), [
            'backup_type' => 'database',
            'backup_name' => 'Backup Admin LSP',
            'storage_disk' => 'backups',
            'encrypt' => '0',
            'verify_after' => '1',
            'queue' => '0',
        ])->assertForbidden();
        $this->actingAs($this->adminLsp)->get(route('admin.backup-restore.schedules.index'))->assertForbidden();
        $this->actingAs($this->adminLsp)->get(route('admin.backup-restore.restore.index'))->assertForbidden();
        $this->actingAs($this->adminLsp)->get(route('admin.backup-restore.verify.index'))->assertForbidden();
        $this->actingAs($this->adminLsp)->get(route('admin.backup-restore.retention.index'))->assertForbidden();
        $this->actingAs($this->adminLsp)->get(route('admin.backup-restore.storage.index'))->assertForbidden();
        $this->actingAs($this->adminLsp)->get(route('admin.backup-restore.history.download', $createdRecord))->assertForbidden();
        $this->actingAs($this->adminLsp)->post(route('admin.backup-restore.history.verify', $createdRecord))->assertForbidden();
        $this->actingAs($this->adminLsp)->delete(route('admin.backup-restore.history.destroy', $createdRecord), ['confirm_name' => $createdRecord->backup_name])->assertForbidden();

        // Direktur: hanya monitoring (lihat dashboard dan riwayat).
        $this->actingAs($this->direktur)->get(route('admin.backup-restore.dashboard'))->assertOk();
        $this->actingAs($this->direktur)->get(route('admin.backup-restore.history.index'))->assertOk();
        $this->actingAs($this->direktur)->get(route('admin.backup-restore.history.show', $createdRecord))->assertOk();
        $this->actingAs($this->direktur)->get(route('admin.backup-restore.create'))->assertForbidden();
        $this->actingAs($this->direktur)->get(route('admin.backup-restore.restore.index'))->assertForbidden();
        $this->actingAs($this->direktur)->get(route('admin.backup-restore.history.download', $createdRecord))->assertForbidden();

        // Alias route baru /admin/backup dapat diakses dengan perilaku sama.
        $this->actingAs($this->superadmin)->get(route('admin.backup.dashboard'))->assertOk()
            ->assertSee('Dashboard Backup & Restore');
        $this->actingAs($this->superadmin)->get(route('admin.backup.history.show', $createdRecord))->assertOk()
            ->assertSee('Detail Backup')
            ->assertSee($createdRecord->backup_uuid);

        // Peran lain tidak memiliki akses sama sekali.
        foreach ([$this->adminMitra, $this->adminTuk, $this->asesor, $this->asesi] as $user) {
            $this->actingAs($user)->get(route('admin.backup-restore.dashboard'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.backup-restore.history.index'))->assertForbidden();
        }
    }

    public function test_restore_requires_superadmin_reauth_confirmation_and_post_only(): void
    {
        $record = $this->runBackup('database');
        $this->assertTrue($record->isRestorable());

        // Admin LSP tidak boleh mengakses restore meskipun password benar.
        $this->actingAs($this->adminLsp)->get(route('admin.backup-restore.restore.show', $record))->assertForbidden();
        $this->actingAs($this->adminLsp)->post(route('admin.backup-restore.restore.authorize', $record), [
            'current_password' => 'password',
            'reason' => 'Alasan restore oleh Admin LSP yang tidak berwenang.',
            'confirm_restore' => '1',
        ])->assertForbidden();

        // Restore tidak pernah dapat dieksekusi via GET.
        $this->actingAs($this->superadmin)->get('/admin/backup-restore/restore/'.$record->getKey().'/eksekusi')->assertStatus(405);
        $this->assertSame(0, RestoreHistory::query()->count());

        // Password salah ditolak.
        $this->actingAs($this->superadmin)
            ->from(route('admin.backup-restore.restore.show', $record))
            ->post(route('admin.backup-restore.restore.authorize', $record), [
                'current_password' => 'password-salah',
                'reason' => 'Alasan restore yang cukup panjang untuk pengujian.',
                'confirm_restore' => '1',
            ])
            ->assertRedirect(route('admin.backup-restore.restore.show', $record))
            ->assertSessionHas('error', 'Autentikasi ulang gagal: password saat ini tidak sesuai.');
        $this->assertSame(0, RestoreHistory::query()->count());
        $this->assertNull(session('backup_restore_authorization'));

        // Konfirmasi eksplisit wajib.
        $this->actingAs($this->superadmin)
            ->from(route('admin.backup-restore.restore.show', $record))
            ->post(route('admin.backup-restore.restore.authorize', $record), [
                'current_password' => 'password',
                'reason' => 'Alasan restore yang cukup panjang untuk pengujian.',
            ])
            ->assertSessionHasErrors('confirm_restore');
        $this->assertSame(0, RestoreHistory::query()->count());

        // Alasan wajib dengan panjang minimum.
        $this->actingAs($this->superadmin)
            ->from(route('admin.backup-restore.restore.show', $record))
            ->post(route('admin.backup-restore.restore.authorize', $record), [
                'current_password' => 'password',
                'reason' => 'pendek',
                'confirm_restore' => '1',
            ])
            ->assertSessionHasErrors('reason');
        $this->assertSame(0, RestoreHistory::query()->count());

        // Konfirmasi tanpa otorisasi sesi ditolak.
        $this->actingAs($this->superadmin)
            ->get(route('admin.backup-restore.restore.confirm', $record))
            ->assertRedirect(route('admin.backup-restore.restore.show', $record))
            ->assertSessionHas('error');

        // Otorisasi valid -> halaman konfirmasi, belum ada restore yang berjalan.
        $authorize = $this->actingAs($this->superadmin)
            ->post(route('admin.backup-restore.restore.authorize', $record), [
                'current_password' => 'password',
                'reason' => 'Pemulihan setelah kesalahan operator pada data uji.',
                'confirm_restore' => '1',
            ]);
        $authorize->assertRedirect(route('admin.backup-restore.restore.confirm', $record));
        $auth = session('backup_restore_authorization');
        $this->assertIsArray($auth);
        $this->assertSame($record->getKey(), $auth['backup_record_id']);
        $this->assertSame('Pemulihan setelah kesalahan operator pada data uji.', $auth['reason']);
        $this->assertNotSame('password', (string) $auth['token']);
        $this->assertSame(0, RestoreHistory::query()->count());

        $this->actingAs($this->superadmin)
            ->get(route('admin.backup-restore.restore.confirm', $record))
            ->assertOk()
            ->assertSee('Konfirmasi Eksekusi Restore')
            ->assertSee('Pemulihan setelah kesalahan operator pada data uji.');

        // Token salah tidak membuat riwayat dan menghapus otorisasi sesi.
        $this->actingAs($this->superadmin)
            ->from(route('admin.backup-restore.restore.show', $record))
            ->post(route('admin.backup-restore.restore.execute', $record), [
                'authorization_token' => 'token-palsu',
            ])
            ->assertRedirect(route('admin.backup-restore.restore.show', $record))
            ->assertSessionHas('error');
        $this->assertSame(0, RestoreHistory::query()->count());
        $this->assertNull(session('backup_restore_authorization'));

        // Alur eksekusi dengan service restore pengganti (tanpa menyentuh database uji).
        $fake = $this->fakeRestoreService();
        $this->app->instance(RestoreService::class, $fake);

        $this->actingAs($this->superadmin)->post(route('admin.backup-restore.restore.authorize', $record), [
            'current_password' => 'password',
            'reason' => 'Pemulihan setelah kesalahan operator pada data uji.',
            'confirm_restore' => '1',
        ])->assertRedirect(route('admin.backup-restore.restore.confirm', $record));
        $token = (string) session('backup_restore_authorization.token');

        // Restore ganda / proses aktif memblokir eksekusi.
        $pending = RestoreHistory::query()->create([
            'backup_record_id' => $record->getKey(),
            'restore_type' => 'database',
            'requested_by' => $this->superadmin->getKey(),
            'restore_reason' => 'Restore lain yang sedang menunggu diproses.',
            'status' => RestoreStatus::Pending,
        ]);
        $this->actingAs($this->superadmin)->post(route('admin.backup-restore.restore.execute', $record), [
            'authorization_token' => $token,
        ])->assertRedirect(route('admin.backup-restore.restore.index'))->assertSessionHas('error');
        $this->assertSame(0, $fake->executeCalls);
        $this->assertNotNull($pending->fresh());
        $pending->delete();

        // Eksekusi valid: token sekali pakai.
        $this->actingAs($this->superadmin)->post(route('admin.backup-restore.restore.authorize', $record), [
            'current_password' => 'password',
            'reason' => 'Pemulihan setelah kesalahan operator pada data uji.',
            'confirm_restore' => '1',
        ]);
        $token = (string) session('backup_restore_authorization.token');

        $this->actingAs($this->superadmin)
            ->post(route('admin.backup-restore.restore.execute', $record), ['authorization_token' => $token])
            ->assertRedirect(route('admin.backup-restore.restore-history.index'))
            ->assertSessionHas('success');

        $history = RestoreHistory::query()->latest('id')->firstOrFail();
        $this->assertSame(RestoreStatus::Completed, $history->status);
        $this->assertSame(1, $fake->executeCalls);
        $this->assertNull(session('backup_restore_authorization'));

        // Replay token yang sama ditolak dan tidak mengeksekusi ulang.
        $this->actingAs($this->superadmin)
            ->post(route('admin.backup-restore.restore.execute', $record), ['authorization_token' => $token])
            ->assertRedirect(route('admin.backup-restore.restore.show', $record))
            ->assertSessionHas('error');
        $this->assertSame(1, $fake->executeCalls);
        $this->assertSame(1, RestoreHistory::query()->count());

        // Otorisasi kedaluwarsa ditolak.
        $this->actingAs($this->superadmin)->post(route('admin.backup-restore.restore.authorize', $record), [
            'current_password' => 'password',
            'reason' => 'Pemulihan setelah kesalahan operator pada data uji.',
            'confirm_restore' => '1',
        ]);
        $expired = (array) session('backup_restore_authorization');
        $expired['expires_at'] = time() - 60;
        session()->put('backup_restore_authorization', $expired);
        $this->actingAs($this->superadmin)
            ->get(route('admin.backup-restore.restore.confirm', $record))
            ->assertRedirect(route('admin.backup-restore.restore.show', $record))
            ->assertSessionHas('error');
        $this->assertSame(1, $fake->executeCalls);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.verify.success',
            'entity_id' => $record->getKey(),
        ]);
    }

    public function test_restore_preflight_rejects_checksum_mismatch(): void
    {
        $record = $this->runBackup('database');
        file_put_contents($this->storedArchivePath($record), 'TAMPERED', FILE_APPEND);

        $this->actingAs($this->superadmin)
            ->get(route('admin.backup-restore.restore.show', $record))
            ->assertOk()
            ->assertSee('Backup tidak lolos pemeriksaan pra-restore')
            ->assertSee('Restore Tidak Tersedia');

        $this->actingAs($this->superadmin)
            ->from(route('admin.backup-restore.restore.show', $record))
            ->post(route('admin.backup-restore.restore.authorize', $record), [
                'current_password' => 'password',
                'reason' => 'Percobaan restore dari backup yang rusak.',
                'confirm_restore' => '1',
            ])
            ->assertRedirect(route('admin.backup-restore.restore.show', $record))
            ->assertSessionHas('error');

        $this->assertSame(0, RestoreHistory::query()->count());
        $this->assertNull(session('backup_restore_authorization'));
    }

    private function fakeRestoreService(): RestoreService
    {
        return new class(app(BackupStorageService::class), app(BackupEncryptionService::class), app(DatabaseBackupService::class), app(FileBackupService::class), app(BackupVerifierService::class), app(BackupService::class), app(BackupNotificationService::class), app(AuditLogService::class)) extends RestoreService
        {
            public int $executeCalls = 0;

            public function execute(RestoreHistory $history, User $actor): RestoreHistory
            {
                $this->executeCalls++;
                $history->status = RestoreStatus::Completed;
                $history->started_at = now();
                $history->completed_at = now();
                $history->verification_result = [
                    'ok' => true,
                    'database_connected' => true,
                    'migrations_count' => 1,
                    'users_count' => 1,
                    'files_restored' => 0,
                    'file_consistency_ok' => true,
                    'verified_at' => now()->toIso8601String(),
                ];
                $history->save();

                return $history;
            }
        };
    }
}
