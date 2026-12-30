<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = Carbon::now('Asia/Jakarta');

        $exists = DB::table('backup_schedules')
            ->where('name', 'Backup Akhir Bulan')
            ->where('frequency', 'end_of_month')
            ->exists();

        if ($exists) {
            return;
        }

        $nextRun = $now->copy()->endOfMonth()->setTime(23, 0, 0);
        if ($nextRun->lte($now)) {
            $nextRun = $now->copy()->startOfMonth()->addMonth()->endOfMonth()->setTime(23, 0, 0);
        }

        DB::table('backup_schedules')->insert([
            'name' => 'Backup Akhir Bulan',
            'backup_type' => 'full',
            'frequency' => 'end_of_month',
            'execution_time' => '23:00:00',
            'day_of_week' => null,
            'day_of_month' => null,
            'retention_days' => 365,
            'storage_disk' => 'backups',
            'encryption_enabled' => false,
            'verify_after' => true,
            'notify_enabled' => true,
            'is_active' => true,
            'next_run_at' => $nextRun,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('backup_schedules')
            ->where('name', 'Backup Akhir Bulan')
            ->where('frequency', 'end_of_month')
            ->delete();
    }
};
