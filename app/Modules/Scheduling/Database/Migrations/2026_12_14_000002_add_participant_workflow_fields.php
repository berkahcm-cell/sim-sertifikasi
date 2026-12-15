<?php

use App\Enums\ScheduleApplicantStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_applicants', function (Blueprint $table): void {
            $table->timestamp('registered_at')->nullable()->after('status');
            $table->timestamp('confirmed_at')->nullable()->after('registered_at');
            $table->timestamp('cancelled_at')->nullable()->after('confirmed_at');
            $table->text('cancellation_reason')->nullable()->after('cancelled_at');
            $table->timestamp('transferred_at')->nullable()->after('cancellation_reason');
            $table->foreignId('transferred_to_schedule_id')->nullable()->after('transferred_at')
                ->constrained('assessment_schedules')->nullOnDelete();

            $table->index('registered_at');
            $table->index('confirmed_at');
            $table->index('transferred_to_schedule_id');
        });

        DB::table('schedule_applicants')
            ->whereNull('registered_at')
            ->update(['registered_at' => DB::raw('created_at')]);

        // Jaminan konkurensi: satu pendaftaran hanya boleh menempati satu jadwal
        // aktif untuk status alur baru. Data historis dengan status lama tidak
        // dipaksa berubah.
        DB::statement(sprintf(
            "CREATE UNIQUE INDEX schedule_applicants_one_active_registration ON schedule_applicants (registration_id) WHERE status IN ('%s', '%s')",
            ScheduleApplicantStatus::Registered->value,
            ScheduleApplicantStatus::Confirmed->value,
        ));
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS schedule_applicants_one_active_registration');

        Schema::table('schedule_applicants', function (Blueprint $table): void {
            $table->dropIndex(['registered_at']);
            $table->dropIndex(['confirmed_at']);
            $table->dropIndex(['transferred_to_schedule_id']);
            $table->dropConstrainedForeignId('transferred_to_schedule_id');
            $table->dropColumn([
                'registered_at',
                'confirmed_at',
                'cancelled_at',
                'cancellation_reason',
                'transferred_at',
            ]);
        });
    }
};
