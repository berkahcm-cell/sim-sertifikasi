<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_schedules', function (Blueprint $table): void {
            $table->foreignId('scheme_version_id')->nullable()->after('scheme_id')
                ->constrained('scheme_versions')->nullOnDelete();
            $table->foreignId('mitra_id')->nullable()->after('scheme_version_id')
                ->constrained('mitras')->restrictOnDelete();
            $table->date('registration_deadline')->nullable()->after('end_time');
            $table->string('location_name')->nullable()->after('registration_deadline');
            $table->string('room_name')->nullable()->after('location_name');
            $table->text('address_snapshot')->nullable()->after('room_name');
            $table->unsignedInteger('participant_capacity')->default(1)->after('address_snapshot');
            $table->unsignedInteger('participant_count')->default(0)->after('participant_capacity');
            $table->string('scheme_name_snapshot')->nullable()->after('participant_count');
            $table->string('scheme_version_snapshot')->nullable()->after('scheme_name_snapshot');
            $table->string('tuk_name_snapshot')->nullable()->after('scheme_version_snapshot');
            $table->text('tuk_address_snapshot')->nullable()->after('tuk_name_snapshot');
            $table->foreignId('updated_by')->nullable()->after('created_by')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('published_at')->nullable()->after('updated_by');
            $table->timestamp('confirmed_at')->nullable()->after('published_at');
            $table->timestamp('cancelled_at')->nullable()->after('confirmed_at');
            $table->text('cancellation_reason')->nullable()->after('cancelled_at');

            $table->index('mitra_id');
            $table->index('scheme_version_id');
            $table->index(['mitra_id', 'assessment_date']);
            $table->index('published_at');
        });

        // Isi snapshot/relasi Mitra untuk data lama agar scoping tetap akurat.
        DB::statement('UPDATE assessment_schedules s SET mitra_id = t.mitra_id FROM tuks t WHERE s.tuk_id = t.id AND s.mitra_id IS NULL');
        DB::statement('UPDATE assessment_schedules s SET location_name = s.location WHERE s.location_name IS NULL');
        DB::statement('UPDATE assessment_schedules s SET scheme_name_snapshot = sc.name FROM schemes sc WHERE s.scheme_id = sc.id AND s.scheme_name_snapshot IS NULL');
        DB::statement('UPDATE assessment_schedules s SET tuk_name_snapshot = t.name, tuk_address_snapshot = t.address FROM tuks t WHERE s.tuk_id = t.id AND s.tuk_name_snapshot IS NULL');
    }

    public function down(): void
    {
        Schema::table('assessment_schedules', function (Blueprint $table): void {
            $table->dropIndex(['mitra_id']);
            $table->dropIndex(['scheme_version_id']);
            $table->dropIndex(['mitra_id', 'assessment_date']);
            $table->dropIndex(['published_at']);

            $table->dropConstrainedForeignId('scheme_version_id');
            $table->dropConstrainedForeignId('mitra_id');
            $table->dropConstrainedForeignId('updated_by');

            $table->dropColumn([
                'registration_deadline',
                'location_name',
                'room_name',
                'address_snapshot',
                'participant_capacity',
                'participant_count',
                'scheme_name_snapshot',
                'scheme_version_snapshot',
                'tuk_name_snapshot',
                'tuk_address_snapshot',
                'published_at',
                'confirmed_at',
                'cancelled_at',
                'cancellation_reason',
            ]);
        });
    }
};
