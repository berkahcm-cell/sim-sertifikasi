<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_execution_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_execution_id')->unique()->constrained('assessments')->cascadeOnDelete();
            $table->text('objectives')->nullable();
            $table->text('scope')->nullable();
            $table->jsonb('methods')->nullable();
            $table->text('instruments')->nullable();
            $table->string('location')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->text('equipment')->nullable();
            $table->text('special_needs')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('prepared_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_execution_plans');
    }
};
