<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessments', function (Blueprint $table): void {
            $table->string('execution_number', 40)->nullable()->after('id');
            $table->foreignId('applicant_id')->nullable()->after('assessment_schedule_id')
                ->constrained('applicants')->nullOnDelete();
            $table->foreignId('scheme_id')->nullable()->after('applicant_id')
                ->constrained('schemes')->nullOnDelete();
            $table->foreignId('scheme_version_id')->nullable()->after('scheme_id')
                ->constrained('scheme_versions')->nullOnDelete();
            $table->foreignId('lead_assessor_id')->nullable()->after('assessor_id')
                ->constrained('assessors')->nullOnDelete();
            $table->string('documentation_status', 30)->default('draft')->after('status');
            $table->jsonb('scheme_snapshot')->nullable()->after('notes');
            $table->timestamp('preparation_started_at')->nullable()->after('started_at');
            $table->timestamp('documentation_submitted_at')->nullable()->after('submitted_at');
            $table->timestamp('documentation_locked_at')->nullable()->after('documentation_submitted_at');
            $table->timestamp('returned_at')->nullable()->after('documentation_locked_at');
            $table->text('return_reason')->nullable()->after('returned_at');
            $table->unsignedInteger('correction_count')->default(0)->after('return_reason');
            $table->text('execution_notes')->nullable()->after('correction_count');
            $table->foreignId('created_by')->nullable()->after('execution_notes')
                ->constrained('users')->nullOnDelete();

            $table->unique('execution_number');
            $table->index('applicant_id');
            $table->index('scheme_id');
            $table->index('scheme_version_id');
            $table->index('lead_assessor_id');
            $table->index('documentation_status');
            $table->index('created_by');
        });

        // Backfill execution numbers for any historical row before enforcing
        // the per-schedule/per-registration uniqueness used by Sprint 17.
        DB::statement("UPDATE assessments SET execution_number = 'EKS-LEGACY-' || id WHERE execution_number IS NULL");

        DB::statement(
            'CREATE UNIQUE INDEX assessments_schedule_registration_unique '
            .'ON assessments (assessment_schedule_id, registration_id) '
            .'WHERE assessment_schedule_id IS NOT NULL'
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS assessments_schedule_registration_unique');

        Schema::table('assessments', function (Blueprint $table): void {
            $table->dropUnique(['execution_number']);
            $table->dropIndex(['applicant_id']);
            $table->dropIndex(['scheme_id']);
            $table->dropIndex(['scheme_version_id']);
            $table->dropIndex(['lead_assessor_id']);
            $table->dropIndex(['documentation_status']);
            $table->dropIndex(['created_by']);
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('lead_assessor_id');
            $table->dropConstrainedForeignId('scheme_version_id');
            $table->dropConstrainedForeignId('scheme_id');
            $table->dropConstrainedForeignId('applicant_id');
            $table->dropColumn([
                'execution_number',
                'documentation_status',
                'scheme_snapshot',
                'preparation_started_at',
                'documentation_submitted_at',
                'documentation_locked_at',
                'returned_at',
                'return_reason',
                'correction_count',
                'execution_notes',
            ]);
        });
    }
};
