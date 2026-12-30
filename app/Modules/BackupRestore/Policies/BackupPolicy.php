<?php

namespace App\Modules\BackupRestore\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Models\BackupRecord;

class BackupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('backup.view') || $user->can('backup.manage');
    }

    public function view(User $user, BackupRecord $record): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->can('backup.manage')
            || $user->can('backup.create')
            || $user->can('backup.create_database')
            || $user->can('backup.create_files')
            || $user->can('backup.create_full');
    }

    public function createType(User $user, string $type): bool
    {
        if ($user->can('backup.manage')) {
            return true;
        }

        $backupType = BackupType::tryFrom($type);
        if (! $backupType) {
            return false;
        }

        return $user->can($backupType->createPermission()) || $user->can('backup.create');
    }

    public function download(User $user, BackupRecord $record): bool
    {
        return $user->can('backup.download') || $user->can('backup.manage');
    }

    public function verify(User $user, ?BackupRecord $record = null): bool
    {
        return $user->can('backup.verify') || $user->can('backup.manage');
    }

    public function delete(User $user, BackupRecord $record): bool
    {
        return $user->can('backup.delete') || $user->can('backup.manage');
    }

    public function manageSchedule(User $user, mixed $schedule = null): bool
    {
        return $user->can('backup.manage_schedule') || $user->can('backup.manage');
    }

    public function manageRetention(User $user, mixed $subject = null): bool
    {
        return $user->can('backup.manage_retention') || $user->can('backup.manage');
    }

    public function manageStorage(User $user, mixed $subject = null): bool
    {
        return $user->can('backup.manage_storage') || $user->can('backup.manage');
    }

    public function viewHistory(User $user, mixed $subject = null): bool
    {
        return $user->can('backup.view_history') || $user->can('backup.manage');
    }

    /**
     * Restore hanya boleh dilakukan Superadmin dengan permission granular
     * sesuai jenis backup. Re-autentikasi dan konfirmasi tetap diwajibkan.
     */
    public function restore(User $user, ?BackupRecord $record = null): bool
    {
        if (! $user->hasRole(UserRole::Superadmin->value)) {
            return false;
        }

        if ($user->can('backup.manage')) {
            return true;
        }

        if ($record && $record->backup_type instanceof BackupType) {
            return $user->can($record->backup_type->restorePermission());
        }

        return $user->can('backup.restore_database')
            || $user->can('backup.restore_files')
            || $user->can('backup.restore_full');
    }
}
