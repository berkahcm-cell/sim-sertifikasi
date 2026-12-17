<?php

use App\Enums\AssessmentResultStatus;
use App\Enums\AssessorRecommendationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 18 memperluas tabel `assessment_results` yang sudah ada (warisan
 * skema awal) menjadi header laporan hasil asesmen. Kolom warisan tetap
 * dipertahankan agar data lama dan relasi lama tidak rusak. Penilaian per KUK
 * disimpan pada tabel `assessment_result_details`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_results', function (Blueprint $table): void {
            $table->foreignId('assessment_execution_id')->nullable()->after('id')
                ->constrained('assessments')->nullOnDelete();
            $table->string('result_number', 40)->nullable()->after('assessment_execution_id');
            $table->foreignId('registration_id')->nullable()->after('result_number')
                ->constrained('registrations')->nullOnDelete();
            $table->foreignId('scheme_id')->nullable()->after('registration_id')
                ->constrained('schemes')->nullOnDelete();
            $table->foreignId('scheme_version_id')->nullable()->after('scheme_id')
                ->constrained('scheme_versions')->nullOnDelete();
            $table->foreignId('lead_assessor_id')->nullable()->after('scheme_version_id')
                ->constrained('assessors')->nullOnDelete();
            $table->string('result_status', 30)->default(AssessmentResultStatus::Draft->value)->after('lead_assessor_id');
            $table->string('assessor_recommendation', 30)->default(AssessorRecommendationStatus::Pending->value)->after('result_status');
            $table->text('recommendation_notes')->nullable()->after('assessor_recommendation');
            $table->text('special_notes')->nullable()->after('recommendation_notes');
            $table->text('summary')->nullable()->after('special_notes');
            $table->timestamp('submitted_at')->nullable()->after('summary');
            $table->timestamp('reviewed_at')->nullable()->after('submitted_at');
            $table->timestamp('returned_at')->nullable()->after('reviewed_at');
            $table->text('returned_reason')->nullable()->after('returned_at');
            $table->unsignedInteger('version_number')->default(1)->after('returned_reason');
            $table->string('document_hash', 64)->nullable()->after('version_number');
            $table->timestamp('document_generated_at')->nullable()->after('document_hash');
            $table->timestamp('closed_at')->nullable()->after('document_generated_at');
            $table->foreignId('created_by')->nullable()->after('closed_at')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->after('created_by')
                ->constrained('users')->nullOnDelete();

            $table->unique('assessment_execution_id', 'assessment_results_execution_unique');
            $table->unique('result_number', 'assessment_results_number_unique');
            $table->index('registration_id');
            $table->index('scheme_id');
            $table->index('scheme_version_id');
            $table->index('lead_assessor_id');
            $table->index('result_status');
            $table->index('assessor_recommendation');
        });
    }

    public function down(): void
    {
        Schema::table('assessment_results', function (Blueprint $table): void {
            $table->dropUnique('assessment_results_execution_unique');
            $table->dropUnique('assessment_results_number_unique');
            $table->dropIndex(['registration_id']);
            $table->dropIndex(['scheme_id']);
            $table->dropIndex(['scheme_version_id']);
            $table->dropIndex(['lead_assessor_id']);
            $table->dropIndex(['result_status']);
            $table->dropIndex(['assessor_recommendation']);

            $table->dropConstrainedForeignId('assessment_execution_id');
            $table->dropConstrainedForeignId('registration_id');
            $table->dropConstrainedForeignId('scheme_id');
            $table->dropConstrainedForeignId('scheme_version_id');
            $table->dropConstrainedForeignId('lead_assessor_id');
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('updated_by');

            $table->dropColumn([
                'result_number',
                'result_status',
                'assessor_recommendation',
                'recommendation_notes',
                'special_notes',
                'summary',
                'submitted_at',
                'reviewed_at',
                'returned_at',
                'returned_reason',
                'version_number',
                'document_hash',
                'document_generated_at',
                'closed_at',
            ]);
        });
    }
};
