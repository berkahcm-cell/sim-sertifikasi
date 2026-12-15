<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_execution_criteria', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_execution_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('competency_unit_id')->constrained('competency_units')->restrictOnDelete();
            $table->foreignId('competency_element_id')->nullable()->constrained('competency_elements')->nullOnDelete();
            $table->foreignId('performance_criteria_id')->constrained('performance_criteria')->restrictOnDelete();
            $table->string('assessment_status', 30)->default('not_assessed');
            $table->text('observation_notes')->nullable();
            $table->text('assessor_notes')->nullable();
            $table->text('evidence_summary')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['assessment_execution_id', 'performance_criteria_id'], 'assessment_execution_criterion_unique');
            $table->index('competency_unit_id');
            $table->index('competency_element_id');
            $table->index('performance_criteria_id');
            $table->index('assessment_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_execution_criteria');
    }
};
