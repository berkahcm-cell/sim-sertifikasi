<?php

namespace Tests\Feature\BackupRestore;

use App\Modules\BackupRestore\Enums\BackupFrequency;
use App\Modules\BackupRestore\Enums\BackupStatus;
use App\Modules\BackupRestore\Enums\BackupType;
use App\Modules\BackupRestore\Models\BackupRecord;
use App\Modules\BackupRestore\Models\BackupSchedule;
use App\Modules\BackupRestore\Services\BackupSchedulerService;
use App\Modules\Notification\Models\Notification;
use Illuminate\Support\Carbon;

class BackupScheduleAutomationTest extends BackupRestoreTestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_default_schedules_match_sprint_specification_and_timezone(): void
    {
        $this->assertSame('Asia/Jakarta', config('sim_serti.backup.timezone'));

        $daily = BackupSchedule::query()->where('name', 'Backup Database Harian')->firstOrFail();
        $weekly = BackupSchedule::query()->where('name', 'Full Backup Mingguan')->firstOrFail();
        $monthly = BackupSchedule::query()->where('name', 'Full Backup Bulanan')->firstOrFail();
        $endOfMonth = BackupSchedule::query()->where('name', 'Backup Akhir Bulan')->firstOrFail();

        $this->assertSame(BackupType::Database, $daily->backup_type);
        $this->assertSame(BackupFrequency::Daily, $daily->frequency);
        $this->assertSame('01:00:00', $daily->execution_time);
        $this->assertSame(7, $daily->retention_days);
        $this->assertTrue($daily->is_active);

        $this->assertSame(BackupType::Full, $weekly->backup_type);
        $this->assertSame(BackupFrequency::Weekly, $weekly->frequency);
        $this->assertSame('02:00:00', $weekly->execution_time);
        $this->assertSame(0, $weekly->day_of_week);
        $this->assertSame(28, $weekly->retention_days);

        $this->assertSame(BackupType::Full, $monthly->backup_type);
        $this->assertSame(BackupFrequency::Monthly, $monthly->frequency);
        $this->assertSame('03:00:00', $monthly->execution_time);
        $this->assertSame(1, $monthly->day_of_month);
        $this->assertSame(365, $monthly->retention_days);

        $this->assertSame(BackupType::Full, $endOfMonth->backup_type);
        $this->assertSame(BackupFrequency::EndOfMonth, $endOfMonth->frequency);
        $this->assertSame('23:00:00', $endOfMonth->execution_time);
        $this->assertNull($endOfMonth->day_of_month);
        $this->assertSame(365, $endOfMonth->retention_days);
        $this->assertTrue($endOfMonth->is_active);
        $this->assertSame('23:00', $endOfMonth->next_run_at?->format('H:i'));

        foreach ([$daily, $weekly, $monthly, $endOfMonth] as $schedule) {
            $this->assertNotNull($schedule->next_run_at);
            $this->assertSame('Asia/Jakarta', $schedule->next_run_at->timezoneName);
        }
    }

    public function test_next_run_calculation_respects_frequency_day_and_wib_timezone(): void
    {
        $scheduler = app(BackupSchedulerService::class);

        $daily = new BackupSchedule([
            'name' => 'Harian Uji',
            'backup_type' => BackupType::Database,
            'frequency' => BackupFrequency::Daily,
            'execution_time' => '01:00',
            'retention_days' => 7,
            'storage_disk' => 'backups',
            'is_active' => true,
        ]);

        $dailyNext = $scheduler->nextRunAt($daily, Carbon::parse('2026-12-27 00:30:00', 'Asia/Jakarta'));
        $this->assertSame('2026-12-27 01:00:00', $dailyNext?->format('Y-m-d H:i:s'));
        $this->assertSame('Asia/Jakarta', $dailyNext?->timezoneName);

        $dailyAfter = $scheduler->nextRunAt($daily, Carbon::parse('2026-12-27 01:30:00', 'Asia/Jakarta'));
        $this->assertSame('2026-12-28 01:00:00', $dailyAfter?->format('Y-m-d H:i:s'));

        $weekly = new BackupSchedule([
            'name' => 'Mingguan Uji',
            'backup_type' => BackupType::Full,
            'frequency' => BackupFrequency::Weekly,
            'execution_time' => '02:00',
            'day_of_week' => 0,
            'retention_days' => 28,
            'storage_disk' => 'backups',
            'is_active' => true,
        ]);

        // 2026-12-27 adalah hari Minggu.
        $weeklySameDay = $scheduler->nextRunAt($weekly, Carbon::parse('2026-12-27 00:00:00', 'Asia/Jakarta'));
        $this->assertSame('2026-12-27 02:00:00', $weeklySameDay?->format('Y-m-d H:i:s'));

        $weeklyAfter = $scheduler->nextRunAt($weekly, Carbon::parse('2026-12-27 03:00:00', 'Asia/Jakarta'));
        $this->assertSame('2027-01-03 02:00:00', $weeklyAfter?->format('Y-m-d H:i:s'));

        $monthly = new BackupSchedule([
            'name' => 'Bulanan Uji',
            'backup_type' => BackupType::Full,
            'frequency' => BackupFrequency::Monthly,
            'execution_time' => '03:00',
            'day_of_month' => 1,
            'retention_days' => 365,
            'storage_disk' => 'backups',
            'is_active' => true,
        ]);

        $monthlyNext = $scheduler->nextRunAt($monthly, Carbon::parse('2026-12-27 10:00:00', 'Asia/Jakarta'));
        $this->assertSame('2027-01-01 03:00:00', $monthlyNext?->format('Y-m-d H:i:s'));

        $monthlyClamped = new BackupSchedule([
            'name' => 'Bulanan Tanggal 31',
            'backup_type' => BackupType::Full,
            'frequency' => BackupFrequency::Monthly,
            'execution_time' => '03:00',
            'day_of_month' => 31,
            'retention_days' => 365,
            'storage_disk' => 'backups',
            'is_active' => true,
        ]);
        $clamped = $scheduler->nextRunAt($monthlyClamped, Carbon::parse('2027-02-01 00:00:00', 'Asia/Jakarta'));
        $this->assertSame('2027-02-28 03:00:00', $clamped?->format('Y-m-d H:i:s'));

        $endOfMonth = new BackupSchedule([
            'name' => 'Akhir Bulan Uji',
            'backup_type' => BackupType::Full,
            'frequency' => BackupFrequency::EndOfMonth,
            'execution_time' => '23:00',
            'retention_days' => 365,
            'storage_disk' => 'backups',
            'is_active' => true,
        ]);

        $eom = $scheduler->nextRunAt($endOfMonth, Carbon::parse('2027-02-10 10:00:00', 'Asia/Jakarta'));
        $this->assertSame('2027-02-28 23:00:00', $eom?->format('Y-m-d H:i:s'));

        $eomLeap = $scheduler->nextRunAt($endOfMonth, Carbon::parse('2028-02-10 10:00:00', 'Asia/Jakarta'));
        $this->assertSame('2028-02-29 23:00:00', $eomLeap?->format('Y-m-d H:i:s'));

        $eomAfter = $scheduler->nextRunAt($endOfMonth, Carbon::parse('2027-02-28 23:30:00', 'Asia/Jakarta'));
        $this->assertSame('2027-03-31 23:00:00', $eomAfter?->format('Y-m-d H:i:s'));

        $manual = new BackupSchedule([
            'name' => 'Manual Uji',
            'backup_type' => BackupType::Database,
            'frequency' => BackupFrequency::Manual,
            'execution_time' => '01:00',
            'retention_days' => 7,
            'storage_disk' => 'backups',
            'is_active' => true,
        ]);
        $this->assertNull($scheduler->nextRunAt($manual));
    }

    public function test_due_schedule_runs_automatically_and_advances_next_run(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-27 01:00:20', 'Asia/Jakarta'));
        BackupSchedule::query()->update(['is_active' => false]);

        $schedule = BackupSchedule::query()->create([
            'name' => 'Backup Harian Uji Otomatis',
            'backup_type' => BackupType::Database,
            'frequency' => BackupFrequency::Daily,
            'execution_time' => '01:00',
            'retention_days' => 5,
            'storage_disk' => 'backups',
            'encryption_enabled' => false,
            'verify_after' => true,
            'notify_enabled' => true,
            'is_active' => true,
            'created_by' => $this->superadmin->getKey(),
            'next_run_at' => Carbon::parse('2026-12-27 01:00:00', 'Asia/Jakarta'),
        ]);

        /** @var BackupSchedulerService $scheduler */
        $scheduler = app(BackupSchedulerService::class);
        $results = $scheduler->runDue();

        $this->assertCount(1, $results);
        $this->assertFalse($results[0]['missed']);
        $this->assertSame('verified', $results[0]['status']);

        $record = BackupRecord::query()->findOrFail($results[0]['backup_id']);
        $this->assertSame(BackupStatus::Verified, $record->status);
        $this->assertSame('scheduled', $record->trigger_type);
        $this->assertSame($schedule->getKey(), $record->backup_schedule_id);
        $this->assertSame(5, $record->retention_days);
        $this->assertSame($this->superadmin->getKey(), $record->created_by);
        $this->assertStringStartsWith('Backup Harian Uji Otomatis ', $record->backup_name);

        $schedule->refresh();
        $this->assertSame('2026-12-27 01:00:20', $schedule->last_run_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-28 01:00:00', $schedule->next_run_at?->format('Y-m-d H:i:s'));

        // Tidak ada notifikasi jadwal terlewat pada eksekusi tepat waktu.
        $this->assertFalse(Notification::query()
            ->where('type', 'backup.schedule_missed')
            ->where('user_id', $this->superadmin->getKey())
            ->exists());
        $this->assertTrue(Notification::query()
            ->where('type', 'backup.success')
            ->where('user_id', $this->superadmin->getKey())
            ->exists());

        // Menjalankan lagi tanpa jadwal jatuh tempo tidak membuat backup baru.
        $again = $scheduler->runDue();
        $this->assertSame([], $again);
        $this->assertSame(1, BackupRecord::query()->where('backup_schedule_id', $schedule->getKey())->count());
    }

    public function test_overdue_schedule_sends_missed_notification_before_running(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-27 02:00:00', 'Asia/Jakarta'));
        BackupSchedule::query()->update(['is_active' => false]);

        $schedule = BackupSchedule::query()->create([
            'name' => 'Backup Terlewat Uji',
            'backup_type' => BackupType::Database,
            'frequency' => BackupFrequency::Daily,
            'execution_time' => '01:00',
            'retention_days' => 7,
            'storage_disk' => 'backups',
            'encryption_enabled' => false,
            'verify_after' => false,
            'notify_enabled' => true,
            'is_active' => true,
            'created_by' => $this->superadmin->getKey(),
            'next_run_at' => Carbon::parse('2026-12-27 01:00:00', 'Asia/Jakarta'),
        ]);

        $results = app(BackupSchedulerService::class)->runDue();

        $this->assertCount(1, $results);
        $this->assertTrue($results[0]['missed']);
        $this->assertSame('completed', $results[0]['status']);

        $this->assertTrue(Notification::query()
            ->where('type', 'backup.schedule_missed')
            ->where('category', 'backup')
            ->where('user_id', $this->superadmin->getKey())
            ->exists());

        $schedule->refresh();
        $this->assertSame('2026-12-28 01:00:00', $schedule->next_run_at?->format('Y-m-d H:i:s'));
    }

    public function test_end_of_month_schedule_can_be_created_through_http(): void
    {
        $response = $this->actingAs($this->superadmin)->post(route('admin.backup-restore.schedules.store'), [
            'name' => 'Jadwal Akhir Bulan Uji',
            'backup_type' => 'full',
            'frequency' => 'end_of_month',
            'execution_time' => '23:00',
            'day_of_week' => '',
            'day_of_month' => '',
            'retention_days' => 365,
            'storage_disk' => 'backups',
            'encryption_enabled' => '0',
            'verify_after' => '1',
            'notify_enabled' => '1',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.backup-restore.schedules.index'))
            ->assertSessionHas('success');

        $schedule = BackupSchedule::query()->where('name', 'Jadwal Akhir Bulan Uji')->firstOrFail();
        $this->assertSame(BackupFrequency::EndOfMonth, $schedule->frequency);
        $this->assertNull($schedule->day_of_month);
        $this->assertNull($schedule->day_of_week);
        $this->assertStringContainsString('Akhir Bulan', $schedule->frequencyLabel());
        $this->assertSame('23:00', $schedule->next_run_at?->format('H:i'));
    }

    public function test_schedule_crud_toggle_run_now_and_audit_through_http(): void
    {
        $response = $this->actingAs($this->superadmin)->post(route('admin.backup-restore.schedules.store'), [
            'name' => 'Jadwal Kustom Uji',
            'backup_type' => 'database',
            'frequency' => 'weekly',
            'execution_time' => '04:15',
            'day_of_week' => 3,
            'day_of_month' => '',
            'retention_days' => 14,
            'storage_disk' => 'backups',
            'encryption_enabled' => '0',
            'verify_after' => '0',
            'notify_enabled' => '1',
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('admin.backup-restore.schedules.index'))
            ->assertSessionHas('success');

        $schedule = BackupSchedule::query()->where('name', 'Jadwal Kustom Uji')->firstOrFail();
        $this->assertSame(BackupFrequency::Weekly, $schedule->frequency);
        $this->assertSame(3, $schedule->day_of_week);
        $this->assertNull($schedule->day_of_month);
        $this->assertSame('04:15:00', $schedule->execution_time);
        $this->assertNotNull($schedule->next_run_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.schedule.create',
            'entity_type' => 'backup_schedule',
            'entity_id' => $schedule->getKey(),
        ]);

        $this->actingAs($this->superadmin)->put(route('admin.backup-restore.schedules.update', $schedule), [
            'name' => 'Jadwal Kustom Diubah',
            'backup_type' => 'database',
            'frequency' => 'monthly',
            'execution_time' => '05:30',
            'day_of_week' => '',
            'day_of_month' => 10,
            'retention_days' => 30,
            'storage_disk' => 'backups',
            'encryption_enabled' => '0',
            'verify_after' => '0',
            'notify_enabled' => '0',
            'is_active' => '1',
        ])->assertRedirect(route('admin.backup-restore.schedules.index'))->assertSessionHas('success');

        $schedule->refresh();
        $this->assertSame('Jadwal Kustom Diubah', $schedule->name);
        $this->assertSame(BackupFrequency::Monthly, $schedule->frequency);
        $this->assertNull($schedule->day_of_week);
        $this->assertSame(10, $schedule->day_of_month);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.schedule.update',
            'entity_id' => $schedule->getKey(),
        ]);

        $this->actingAs($this->superadmin)->post(route('admin.backup-restore.schedules.toggle', $schedule))
            ->assertRedirect()->assertSessionHas('success');
        $schedule->refresh();
        $this->assertFalse($schedule->is_active);
        $this->assertNull($schedule->next_run_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.schedule.deactivate',
            'entity_id' => $schedule->getKey(),
        ]);

        $this->actingAs($this->superadmin)->post(route('admin.backup-restore.schedules.run', $schedule))
            ->assertRedirect()->assertSessionHas('success');
        $record = BackupRecord::query()->where('backup_schedule_id', $schedule->getKey())->latest('id')->firstOrFail();
        $this->assertSame(BackupStatus::Completed, $record->status);
        $this->assertSame($this->superadmin->getKey(), $record->created_by);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.schedule.run_now',
            'entity_id' => $schedule->getKey(),
        ]);

        $this->actingAs($this->superadmin)->delete(route('admin.backup-restore.schedules.destroy', $schedule))
            ->assertRedirect(route('admin.backup-restore.schedules.index'))->assertSessionHas('success');
        $this->assertDatabaseMissing('backup_schedules', ['id' => $schedule->getKey()]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'backup.schedule.delete',
            'entity_id' => $schedule->getKey(),
        ]);
        // Riwayat backup tetap ada meskipun jadwal dihapus.
        $this->assertDatabaseHas('backup_records', ['id' => $record->getKey(), 'backup_schedule_id' => null]);

        // Admin LSP tidak boleh mengelola jadwal.
        $this->actingAs($this->adminLsp)
            ->post(route('admin.backup-restore.schedules.store'), ['name' => 'Ditolak'])
            ->assertForbidden();
    }
}
