<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_observations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_execution_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('performance_criteria_id')->nullable()->constrained('performance_criteria')->nullOnDelete();
            $table->foreignId('evidence_id')->nullable()->constrained('assessment_evidences')->nullOnDelete();
            $table->string('method', 40)->default('observation');
            $table->timestamp('observed_at');
            $table->text('activity')->nullable();
            $table->text('conditions')->nullable();
            $table->text('notes')->nullable();
            $table->text('applicant_response')->nullable();
            $table->foreignId('assessor_id')->nullable()->constrained('assessors')->nullOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('assessment_execution_id');
            $table->index('performance_criteria_id');
            $table->index('evidence_id');
            $table->index('method');
            $table->index('observed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_observations');
    }
};
