<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('backup_schedules', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('backup_type', 20);
            $table->string('frequency', 20);
            $table->time('execution_time')->default('01:00:00');
            $table->unsignedTinyInteger('day_of_week')->nullable();
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->unsignedInteger('retention_days')->default(7);
            $table->string('storage_disk', 60)->default('backups');
            $table->boolean('encryption_enabled')->default(false);
            $table->boolean('verify_after')->default(true);
            $table->boolean('notify_enabled')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'next_run_at']);
        });

        Schema::create('backup_records', function (Blueprint $table): void {
            $table->id();
            $table->uuid('backup_uuid')->unique();
            $table->string('backup_name', 150);
            $table->string('backup_type', 20);
            $table->string('storage_disk', 60);
            $table->string('storage_path', 500);
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('checksum', 64)->nullable();
            $table->string('encryption_status', 20)->default('none');
            $table->string('manifest_path', 500)->nullable();
            $table->string('application_version', 60)->nullable();
            $table->string('database_version', 60)->nullable();
            $table->string('status', 20)->default('pending');
            $table->string('verification_status', 20)->default('pending');
            $table->text('verification_message')->nullable();
            $table->boolean('is_protected')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('backup_schedule_id')->nullable()->constrained('backup_schedules')->nullOnDelete();
            $table->string('trigger_type', 20)->default('manual');
            $table->unsignedInteger('retention_days')->nullable();
            $table->text('description')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'backup_type']);
            $table->index(['created_at', 'is_protected']);
        });

        Schema::create('restore_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('backup_record_id')->nullable()->constrained('backup_records')->nullOnDelete();
            $table->string('restore_type', 20);
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('restore_reason');
            $table->foreignId('pre_restore_backup_id')->nullable()->constrained('backup_records')->nullOnDelete();
            $table->string('status', 20)->default('pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->jsonb('verification_result')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        $now = Carbon::now('Asia/Jakarta');

        $defaults = [
            [
                'name' => 'Backup Database Harian',
                'backup_type' => 'database',
                'frequency' => 'daily',
                'execution_time' => '01:00:00',
                'day_of_week' => null,
                'day_of_month' => null,
                'retention_days' => 7,
                'storage_disk' => 'backups',
                'encryption_enabled' => false,
                'verify_after' => true,
                'notify_enabled' => true,
                'is_active' => true,
                'next_run_at' => $this->nextDaily($now, 1, 0),
            ],
            [
                'name' => 'Full Backup Mingguan',
                'backup_type' => 'full',
                'frequency' => 'weekly',
                'execution_time' => '02:00:00',
                'day_of_week' => 0,
                'day_of_month' => null,
                'retention_days' => 28,
                'storage_disk' => 'backups',
                'encryption_enabled' => false,
                'verify_after' => true,
                'notify_enabled' => true,
                'is_active' => true,
                'next_run_at' => $this->nextWeekly($now, 0, 2, 0),
            ],
            [
                'name' => 'Full Backup Bulanan',
                'backup_type' => 'full',
                'frequency' => 'monthly',
                'execution_time' => '03:00:00',
                'day_of_week' => null,
                'day_of_month' => 1,
                'retention_days' => 365,
                'storage_disk' => 'backups',
                'encryption_enabled' => false,
                'verify_after' => true,
                'notify_enabled' => true,
                'is_active' => true,
                'next_run_at' => $this->nextMonthly($now, 1, 3, 0),
            ],
        ];

        foreach ($defaults as $row) {
            DB::table('backup_schedules')->insert($row + [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('restore_histories');
        Schema::dropIfExists('backup_records');
        Schema::dropIfExists('backup_schedules');
    }

    private function nextDaily(Carbon $now, int $hour, int $minute): Carbon
    {
        $candidate = $now->copy()->setTime($hour, $minute, 0);

        return $candidate->lte($now) ? $candidate->addDay() : $candidate;
    }

    private function nextWeekly(Carbon $now, int $dayOfWeek, int $hour, int $minute): Carbon
    {
        $candidate = $now->copy()->startOfWeek(Carbon::SUNDAY)->addDays($dayOfWeek)->setTime($hour, $minute, 0);

        return $candidate->lte($now) ? $candidate->addWeek() : $candidate;
    }

    private function nextMonthly(Carbon $now, int $dayOfMonth, int $hour, int $minute): Carbon
    {
        $candidate = $now->copy()->startOfMonth()->addDays($dayOfMonth - 1)->setTime($hour, $minute, 0);

        return $candidate->lte($now) ? $candidate->addMonthNoOverflow()->startOfMonth()->addDays($dayOfMonth - 1)->setTime($hour, $minute, 0) : $candidate;
    }
};
