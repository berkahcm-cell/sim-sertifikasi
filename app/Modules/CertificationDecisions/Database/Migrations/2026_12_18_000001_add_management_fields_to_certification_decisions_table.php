<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 19 memperluas tabel warisan `certification_decisions` secara aditif
 * menjadi keputusan sertifikasi yang dikelola penuh (eligibility, penugasan,
 * review, approval, koreksi berversi, dokumen). Kolom warisan (`status`,
 * `decided_by`, `decision_number`, dan lain-lain) dipertahankan agar dashboard
 * dan aturan penerbitan sertifikat yang sudah ada tetap bekerja.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certification_decisions', function (Blueprint $table): void {
            $table->foreignId('assessment_result_id')->nullable()->after('assessment_id')
                ->constrained('assessment_results')->nullOnDelete();
            $table->foreignId('assessment_execution_id')->nullable()->after('assessment_result_id')
                ->constrained('assessments')->nullOnDelete();
            $table->foreignId('applicant_id')->nullable()->after('assessment_execution_id')
                ->constrained('applicants')->nullOnDelete();
            $table->foreignId('scheme_id')->nullable()->after('applicant_id')
                ->constrained('schemes')->nullOnDelete();
            $table->foreignId('scheme_version_id')->nullable()->after('scheme_id')
                ->constrained('scheme_versions')->nullOnDelete();
            $table->foreignId('mitra_id')->nullable()->after('scheme_version_id')
                ->constrained('mitras')->nullOnDelete();
            $table->foreignId('tuk_id')->nullable()->after('mitra_id')
                ->constrained('tuks')->nullOnDelete();
            $table->string('assessor_recommendation', 30)->nullable()->after('tuk_id');
            $table->string('decision_status', 30)->default('draft')->after('status');
            $table->text('decision_notes')->nullable()->after('notes');
            $table->text('decision_reason')->nullable()->after('decision_notes');
            $table->foreignId('assigned_decider_id')->nullable()->after('decided_by')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_by')->nullable()->after('assigned_decider_id')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable()->after('assigned_by');
            $table->foreignId('approved_by')->nullable()->after('assigned_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->unsignedInteger('version_number')->default(1)->after('approved_at');
            $table->boolean('is_current')->default(true)->after('version_number');
            $table->foreignId('supersedes_decision_id')->nullable()->after('is_current')
                ->constrained('certification_decisions')->nullOnDelete();
            $table->foreignId('superseded_by_decision_id')->nullable()->after('supersedes_decision_id')
                ->constrained('certification_decisions')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->after('superseded_by_decision_id')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')
                ->constrained('users')->nullOnDelete();
            $table->string('document_hash', 64)->nullable()->after('updated_by');
            $table->timestamp('document_generated_at')->nullable()->after('document_hash');
            $table->string('document_template_version', 20)->nullable()->after('document_generated_at');
            $table->jsonb('metadata')->nullable()->after('document_template_version');

            $table->index('decision_status');
            $table->index('assessment_result_id');
            $table->index('assessment_execution_id');
            $table->index('applicant_id');
            $table->index('scheme_id');
            $table->index('scheme_version_id');
            $table->index('mitra_id');
            $table->index('tuk_id');
            $table->index('assigned_decider_id');
            $table->index('assigned_by');
            $table->index('approved_by');
            $table->index('is_current');
            $table->index('supersedes_decision_id');
            $table->index('superseded_by_decision_id');
            $table->index('created_by');
            $table->index('updated_by');
        });

        // Backfill data warisan sebelum constraint unik diberlakukan. Setiap
        // pendaftaran mendapat nomor versi berurutan; hanya baris terakhir yang
        // current. Status warisan dipetakan ke status keputusan baru.
        DB::statement(<<<'SQL'
            WITH numbered AS (
                SELECT id,
                       ROW_NUMBER() OVER (PARTITION BY registration_id ORDER BY id) AS rn,
                       COUNT(*) OVER (PARTITION BY registration_id) AS cnt
                FROM certification_decisions
            )
            UPDATE certification_decisions cd
            SET version_number = numbered.rn,
                is_current = (numbered.rn = numbered.cnt)
            FROM numbered
            WHERE cd.id = numbered.id
        SQL);

        DB::statement(<<<'SQL'
            UPDATE certification_decisions
            SET decision_status = CASE status
                WHEN 'competent' THEN 'competent'
                WHEN 'not_yet_competent' THEN 'not_yet_competent'
                WHEN 'deferred' THEN 'deferred'
                WHEN 'cancelled' THEN 'cancelled'
                ELSE 'draft'
            END
        SQL);

        Schema::table('certification_decisions', function (Blueprint $table): void {
            $table->unique(['registration_id', 'version_number'], 'certification_decisions_registration_version_unique');
        });

        DB::statement(
            'CREATE UNIQUE INDEX certification_decisions_current_unique '
            .'ON certification_decisions (registration_id) '
            ."WHERE is_current = true AND decision_status <> 'cancelled'"
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS certification_decisions_current_unique');

        Schema::table('certification_decisions', function (Blueprint $table): void {
            $table->dropUnique('certification_decisions_registration_version_unique');
            $table->dropIndex(['decision_status']);
            $table->dropIndex(['assessment_result_id']);
            $table->dropIndex(['assessment_execution_id']);
            $table->dropIndex(['applicant_id']);
            $table->dropIndex(['scheme_id']);
            $table->dropIndex(['scheme_version_id']);
            $table->dropIndex(['mitra_id']);
            $table->dropIndex(['tuk_id']);
            $table->dropIndex(['assigned_decider_id']);
            $table->dropIndex(['assigned_by']);
            $table->dropIndex(['approved_by']);
            $table->dropIndex(['is_current']);
            $table->dropIndex(['supersedes_decision_id']);
            $table->dropIndex(['superseded_by_decision_id']);
            $table->dropIndex(['created_by']);
            $table->dropIndex(['updated_by']);
            $table->dropConstrainedForeignId('assessment_result_id');
            $table->dropConstrainedForeignId('assessment_execution_id');
            $table->dropConstrainedForeignId('applicant_id');
            $table->dropConstrainedForeignId('scheme_id');
            $table->dropConstrainedForeignId('scheme_version_id');
            $table->dropConstrainedForeignId('mitra_id');
            $table->dropConstrainedForeignId('tuk_id');
            $table->dropConstrainedForeignId('assigned_decider_id');
            $table->dropConstrainedForeignId('assigned_by');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropConstrainedForeignId('supersedes_decision_id');
            $table->dropConstrainedForeignId('superseded_by_decision_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('updated_by');
            $table->dropColumn([
                'assessor_recommendation',
                'decision_status',
                'decision_notes',
                'decision_reason',
                'assigned_at',
                'approved_at',
                'version_number',
                'is_current',
                'document_hash',
                'document_generated_at',
                'document_template_version',
                'metadata',
            ]);
        });
    }
};
