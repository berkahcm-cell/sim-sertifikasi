<?php

namespace App\Modules\BackupRestore\Policies;

use App\Enums\UserRole;
use App\Models\User;
use App\Modules\BackupRestore\Models\BackupRecord;

class BackupPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('backup.view');
    }

    public function view(User $user, BackupRecord $record): bool
    {
        return $user->can('backup.view');
    }

    public function create(User $user): bool
    {
        return $user->can('backup.create');
    }

    public function download(User $user, BackupRecord $record): bool
    {
        return $user->can('backup.download');
    }

    public function verify(User $user, ?BackupRecord $record = null): bool
    {
        return $user->can('backup.verify');
    }

    public function delete(User $user, BackupRecord $record): bool
    {
        return $user->can('backup.delete');
    }

    public function manageSchedule(User $user, mixed $schedule = null): bool
    {
        return $user->can('backup.manage_schedule');
    }

    public function manageRetention(User $user, mixed $subject = null): bool
    {
        return $user->can('backup.manage_retention');
    }

    public function manageStorage(User $user, mixed $subject = null): bool
    {
        return $user->can('backup.manage_storage');
    }

    public function viewHistory(User $user, mixed $subject = null): bool
    {
        return $user->can('backup.view_history');
    }

    /**
     * Restore hanya boleh dilakukan Superadmin yang memiliki permission
     * backup.restore. Pemeriksaan autentikasi ulang dan konfirmasi dilakukan
     * pada lapisan controller/service.
     */
    public function restore(User $user): bool
    {
        return $user->hasRole(UserRole::Superadmin->value)
            && $user->can('backup.restore');
    }
}
