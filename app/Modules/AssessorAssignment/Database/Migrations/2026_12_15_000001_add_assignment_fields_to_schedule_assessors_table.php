<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_assessors', function (Blueprint $table): void {
            $table->string('assignment_number', 30)->nullable()->after('id');
            $table->string('status', 20)->default('pending')->after('role');
            $table->timestamp('responded_at')->nullable()->after('assigned_at');
            $table->timestamp('accepted_at')->nullable()->after('responded_at');
            $table->timestamp('rejected_at')->nullable()->after('accepted_at');
            $table->text('rejection_reason')->nullable()->after('rejected_at');
            $table->text('assignment_notes')->nullable()->after('rejection_reason');
            $table->timestamp('confirmed_at')->nullable()->after('assignment_notes');
            $table->timestamp('replaced_at')->nullable()->after('confirmed_at');
            $table->text('replacement_reason')->nullable()->after('replaced_at');
            $table->foreignId('replaced_by_assignment_id')->nullable()->after('replacement_reason')
                ->constrained('schedule_assessors')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable()->after('replaced_by_assignment_id');
            $table->text('cancellation_reason')->nullable()->after('cancelled_at');

            $table->index('assignment_number');
            $table->index('status');
            $table->index(['assessment_schedule_id', 'status']);
            $table->index(['assessor_id', 'status']);
        });

        // Data pivot lama dianggap sudah dikonfirmasi agar tidak dihitung
        // sebagai penawaran baru. Nomor penugasan legacy tetap unik.
        DB::statement("UPDATE schedule_assessors SET status = 'confirmed' WHERE status = 'pending'");
        DB::statement("UPDATE schedule_assessors SET assignment_number = 'TGS-LEGACY-' || id WHERE assignment_number IS NULL");

        // Satu asesor boleh memiliki riwayat penugasan lebih dari satu kali
        // pada jadwal yang sama setelah penggantian. Keunikan hanya berlaku
        // untuk penugasan yang masih aktif.
        DB::statement('ALTER TABLE schedule_assessors DROP CONSTRAINT IF EXISTS schedule_assessors_assessment_schedule_id_assessor_id_unique');
        DB::statement("CREATE UNIQUE INDEX schedule_assessors_active_assessor_unique ON schedule_assessors (assessment_schedule_id, assessor_id) WHERE status IN ('pending', 'offered', 'accepted', 'confirmed')");
        DB::statement("CREATE UNIQUE INDEX schedule_assessors_one_active_lead_unique ON schedule_assessors (assessment_schedule_id) WHERE role = 'lead_assessor' AND status IN ('pending', 'offered', 'accepted', 'confirmed')");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS schedule_assessors_active_assessor_unique');
        DB::statement('DROP INDEX IF EXISTS schedule_assessors_one_active_lead_unique');
        DB::statement('ALTER TABLE schedule_assessors ADD CONSTRAINT schedule_assessors_assessment_schedule_id_assessor_id_unique UNIQUE (assessment_schedule_id, assessor_id)');

        Schema::table('schedule_assessors', function (Blueprint $table): void {
            $table->dropIndex(['assignment_number']);
            $table->dropIndex(['status']);
            $table->dropIndex(['assessment_schedule_id', 'status']);
            $table->dropIndex(['assessor_id', 'status']);
            $table->dropConstrainedForeignId('replaced_by_assignment_id');
            $table->dropColumn([
                'assignment_number',
                'status',
                'responded_at',
                'accepted_at',
                'rejected_at',
                'rejection_reason',
                'assignment_notes',
                'confirmed_at',
                'replaced_at',
                'replacement_reason',
                'cancelled_at',
                'cancellation_reason',
            ]);
        });
    }
};
