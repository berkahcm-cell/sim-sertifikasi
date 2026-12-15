<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assessment_evidences', function (Blueprint $table): void {
            $table->string('evidence_number', 40)->nullable()->after('id');
            $table->foreignId('competency_unit_id')->nullable()->after('assessment_item_id')
                ->constrained('competency_units')->nullOnDelete();
            $table->foreignId('competency_element_id')->nullable()->after('competency_unit_id')
                ->constrained('competency_elements')->nullOnDelete();
            $table->foreignId('performance_criteria_id')->nullable()->after('competency_element_id')
                ->constrained('performance_criteria')->nullOnDelete();
            $table->foreignId('assessment_instrument_id')->nullable()->after('performance_criteria_id')
                ->constrained('assessment_instruments')->nullOnDelete();
            $table->string('evidence_type', 40)->nullable()->after('type');
            $table->text('description')->nullable()->after('title');
            $table->string('source', 120)->nullable()->after('description');
            $table->timestamp('collected_at')->nullable()->after('captured_at');
            $table->foreignId('collected_by')->nullable()->after('collected_at')
                ->constrained('users')->nullOnDelete();
            $table->string('verification_status', 30)->default('pending')->after('collected_by');
            $table->text('notes')->nullable()->after('verification_status');

            $table->unique('evidence_number');
            $table->index('competency_unit_id');
            $table->index('competency_element_id');
            $table->index('performance_criteria_id');
            $table->index('assessment_instrument_id');
            $table->index('evidence_type');
            $table->index('collected_by');
            $table->index('verification_status');
        });

        DB::statement("UPDATE assessment_evidences SET evidence_number = 'BUKTI-LEGACY-' || id WHERE evidence_number IS NULL");
    }

    public function down(): void
    {
        Schema::table('assessment_evidences', function (Blueprint $table): void {
            $table->dropUnique(['evidence_number']);
            $table->dropIndex(['competency_unit_id']);
            $table->dropIndex(['competency_element_id']);
            $table->dropIndex(['performance_criteria_id']);
            $table->dropIndex(['assessment_instrument_id']);
            $table->dropIndex(['evidence_type']);
            $table->dropIndex(['collected_by']);
            $table->dropIndex(['verification_status']);
            $table->dropConstrainedForeignId('collected_by');
            $table->dropConstrainedForeignId('assessment_instrument_id');
            $table->dropConstrainedForeignId('performance_criteria_id');
            $table->dropConstrainedForeignId('competency_element_id');
            $table->dropConstrainedForeignId('competency_unit_id');
            $table->dropColumn([
                'evidence_number',
                'evidence_type',
                'description',
                'source',
                'collected_at',
                'verification_status',
                'notes',
            ]);
        });
    }
};
