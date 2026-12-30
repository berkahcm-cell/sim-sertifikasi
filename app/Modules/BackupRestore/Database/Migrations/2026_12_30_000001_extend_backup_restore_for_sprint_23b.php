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
        if (! Schema::hasTable('backup_storage_locations')) {
            Schema::create('backup_storage_locations', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150)->unique();
                $table->string('driver', 30)->default('local');
                $table->jsonb('configuration')->nullable();
                $table->boolean('enabled')->default(true);
                $table->boolean('is_default')->default(false);
                $table->timestamps();

                $table->index(['enabled', 'is_default']);
            });
        }

        $now = Carbon::now('Asia/Jakarta');
        $defaultLocationId = DB::table('backup_storage_locations')->insertGetId([
            'name' => 'Local Backup Storage (privat)',
            'driver' => 'local',
            'configuration' => json_encode([
                'disk' => 'backups',
                'root' => 'storage/app/backups',
                'visibility' => 'private',
            ], JSON_THROW_ON_ERROR),
            'enabled' => true,
            'is_default' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        Schema::table('backup_records', function (Blueprint $table): void {
            if (! Schema::hasColumn('backup_records', 'backup_code')) {
                $table->string('backup_code', 40)->nullable()->unique();
            }
            if (! Schema::hasColumn('backup_records', 'backup_scope')) {
                $table->string('backup_scope', 30)->nullable();
            }
            if (! Schema::hasColumn('backup_records', 'storage_location_id')) {
                $table->foreignId('storage_location_id')->nullable()->constrained('backup_storage_locations')->nullOnDelete();
            }
            if (! Schema::hasColumn('backup_records', 'archive_path')) {
                $table->string('archive_path', 500)->nullable();
            }
            if (! Schema::hasColumn('backup_records', 'archive_filename')) {
                $table->string('archive_filename', 255)->nullable();
            }
            if (! Schema::hasColumn('backup_records', 'archive_size')) {
                $table->unsignedBigInteger('archive_size')->nullable();
            }
            if (! Schema::hasColumn('backup_records', 'checksum_sha256')) {
                $table->string('checksum_sha256', 64)->nullable();
            }
            if (! Schema::hasColumn('backup_records', 'encryption_enabled')) {
                $table->boolean('encryption_enabled')->default(false);
            }
            if (! Schema::hasColumn('backup_records', 'encryption_version')) {
                $table->string('encryption_version', 20)->nullable();
            }
            if (! Schema::hasColumn('backup_records', 'database_name')) {
                $table->string('database_name', 120)->nullable();
            }
            if (! Schema::hasColumn('backup_records', 'duration_seconds')) {
                $table->unsignedInteger('duration_seconds')->nullable();
            }
            if (! Schema::hasColumn('backup_records', 'triggered_by')) {
                $table->string('triggered_by', 30)->nullable();
            }
        });

        Schema::table('backup_schedules', function (Blueprint $table): void {
            if (! Schema::hasColumn('backup_schedules', 'schedule_time')) {
                $table->time('schedule_time')->nullable();
            }
            if (! Schema::hasColumn('backup_schedules', 'enabled')) {
                $table->boolean('enabled')->default(true);
            }
            if (! Schema::hasColumn('backup_schedules', 'storage_location_id')) {
                $table->foreignId('storage_location_id')->nullable()->constrained('backup_storage_locations')->nullOnDelete();
            }
            if (! Schema::hasColumn('backup_schedules', 'retention_daily')) {
                $table->unsignedInteger('retention_daily')->nullable();
            }
            if (! Schema::hasColumn('backup_schedules', 'retention_weekly')) {
                $table->unsignedInteger('retention_weekly')->nullable();
            }
            if (! Schema::hasColumn('backup_schedules', 'retention_monthly')) {
                $table->unsignedInteger('retention_monthly')->nullable();
            }
        });

        Schema::table('restore_histories', function (Blueprint $table): void {
            if (! Schema::hasColumn('restore_histories', 'restore_code')) {
                $table->string('restore_code', 40)->nullable()->unique();
            }
            if (! Schema::hasColumn('restore_histories', 'target_environment')) {
                $table->string('target_environment', 30)->default('production');
            }
            if (! Schema::hasColumn('restore_histories', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('restore_histories', 'duration_seconds')) {
                $table->unsignedInteger('duration_seconds')->nullable();
            }
            if (! Schema::hasColumn('restore_histories', 'safety_backup_id')) {
                $table->foreignId('safety_backup_id')->nullable()->constrained('backup_records')->nullOnDelete();
            }
        });

        // Sinkronkan data lama ke kolom Sprint 23B tanpa mengubah nilai lama.
        foreach (DB::table('backup_records')->orderBy('id')->cursor() as $row) {
            $created = $row->created_at ? Carbon::parse($row->created_at, 'Asia/Jakarta') : $now;
            $code = $row->backup_code ?: 'BK-'.$created->format('Ymd').'-'.str_pad((string) $row->id, 6, '0', STR_PAD_LEFT);
            $started = $row->started_at ? Carbon::parse($row->started_at) : null;
            $completed = $row->completed_at ? Carbon::parse($row->completed_at) : null;

            DB::table('backup_records')->where('id', $row->id)->update([
                'backup_code' => $code,
                'backup_scope' => $row->backup_scope ?: $row->backup_type,
                'storage_location_id' => $row->storage_location_id ?: ($row->storage_disk === 'backups' ? $defaultLocationId : null),
                'archive_path' => $row->archive_path ?: $row->storage_path,
                'archive_filename' => $row->archive_filename ?: ($row->storage_path ? basename((string) $row->storage_path) : null),
                'archive_size' => $row->archive_size ?: $row->file_size,
                'checksum_sha256' => $row->checksum_sha256 ?: $row->checksum,
                'encryption_enabled' => (bool) ($row->encryption_status === 'encrypted'),
                'encryption_version' => $row->encryption_version ?: ($row->encryption_status === 'encrypted' ? 'v1' : null),
                'duration_seconds' => $row->duration_seconds ?? (($started && $completed) ? max(0, $completed->diffInSeconds($started)) : null),
                'triggered_by' => $row->triggered_by ?: $row->trigger_type,
            ]);
        }

        foreach (DB::table('backup_schedules')->orderBy('id')->cursor() as $row) {
            DB::table('backup_schedules')->where('id', $row->id)->update([
                'schedule_time' => $row->schedule_time ?: $row->execution_time,
                'enabled' => $row->enabled ?? (bool) $row->is_active,
                'storage_location_id' => $row->storage_location_id ?: ($row->storage_disk === 'backups' ? $defaultLocationId : null),
                'retention_daily' => $row->retention_daily ?: ($row->frequency === 'daily' ? $row->retention_days : null),
                'retention_weekly' => $row->retention_weekly ?: ($row->frequency === 'weekly' ? $row->retention_days : null),
                'retention_monthly' => $row->retention_monthly ?: (in_array($row->frequency, ['monthly', 'end_of_month'], true) ? $row->retention_days : null),
            ]);
        }

        foreach (DB::table('restore_histories')->orderBy('id')->cursor() as $row) {
            $created = $row->created_at ? Carbon::parse($row->created_at, 'Asia/Jakarta') : $now;
            $started = $row->started_at ? Carbon::parse($row->started_at) : null;
            $completed = $row->completed_at ? Carbon::parse($row->completed_at) : null;

            DB::table('restore_histories')->where('id', $row->id)->update([
                'restore_code' => $row->restore_code ?: 'RS-'.$created->format('Ymd').'-'.str_pad((string) $row->id, 6, '0', STR_PAD_LEFT),
                'target_environment' => $row->target_environment ?: 'production',
                'duration_seconds' => $row->duration_seconds ?? (($started && $completed) ? max(0, $completed->diffInSeconds($started)) : null),
                'safety_backup_id' => $row->safety_backup_id ?: $row->pre_restore_backup_id,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('restore_histories', function (Blueprint $table): void {
            foreach (['safety_backup_id', 'duration_seconds', 'approved_by', 'target_environment', 'restore_code'] as $column) {
                if (Schema::hasColumn('restore_histories', $column)) {
                    if (in_array($column, ['safety_backup_id', 'approved_by'], true)) {
                        $table->dropConstrainedForeignId($column);
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });

        Schema::table('backup_schedules', function (Blueprint $table): void {
            foreach (['retention_monthly', 'retention_weekly', 'retention_daily', 'storage_location_id', 'enabled', 'schedule_time'] as $column) {
                if (Schema::hasColumn('backup_schedules', $column)) {
                    if ($column === 'storage_location_id') {
                        $table->dropConstrainedForeignId($column);
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });

        Schema::table('backup_records', function (Blueprint $table): void {
            foreach (['triggered_by', 'duration_seconds', 'database_name', 'encryption_version', 'encryption_enabled', 'checksum_sha256', 'archive_size', 'archive_filename', 'archive_path', 'storage_location_id', 'backup_scope', 'backup_code'] as $column) {
                if (Schema::hasColumn('backup_records', $column)) {
                    if ($column === 'storage_location_id') {
                        $table->dropConstrainedForeignId($column);
                    } else {
                        $table->dropColumn($column);
                    }
                }
            }
        });

        Schema::dropIfExists('backup_storage_locations');
    }
};
