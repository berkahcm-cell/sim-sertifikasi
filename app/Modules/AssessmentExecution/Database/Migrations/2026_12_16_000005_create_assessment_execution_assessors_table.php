<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_execution_assessors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_execution_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('schedule_assessor_id')->nullable()->constrained('schedule_assessors')->nullOnDelete();
            $table->foreignId('assessor_id')->constrained('assessors')->restrictOnDelete();
            $table->string('role', 30)->default('member_assessor');
            $table->string('participation_status', 30)->default('assigned');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['assessment_execution_id', 'assessor_id']);
            $table->index('assessor_id');
            $table->index('schedule_assessor_id');
            $table->index('participation_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_execution_assessors');
    }
};
