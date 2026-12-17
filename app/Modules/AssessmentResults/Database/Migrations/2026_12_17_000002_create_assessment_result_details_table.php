<?php

use App\Enums\CompetencyResult;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_result_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_result_id')->constrained('assessment_results')->cascadeOnDelete();
            $table->foreignId('competency_unit_id')->constrained('competency_units')->restrictOnDelete();
            $table->foreignId('competency_element_id')->nullable()->constrained('competency_elements')->nullOnDelete();
            $table->foreignId('performance_criteria_id')->constrained('performance_criteria')->restrictOnDelete();
            $table->string('result', 30)->default(CompetencyResult::NotAssessed->value);
            $table->text('justification')->nullable();
            $table->text('evidence_summary')->nullable();
            $table->text('assessor_notes')->nullable();
            $table->string('assessment_method', 60)->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('assessors')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();

            $table->unique(['assessment_result_id', 'performance_criteria_id'], 'assessment_result_detail_criterion_unique');
            $table->index('competency_unit_id');
            $table->index('competency_element_id');
            $table->index('performance_criteria_id');
            $table->index('result');
            $table->index('assessed_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_result_details');
    }
};
