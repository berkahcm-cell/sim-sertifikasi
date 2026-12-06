<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('assessment_instrument_id')->nullable()->constrained('assessment_instruments')->nullOnDelete();
            $table->foreignId('competency_unit_id')->nullable()->constrained('competency_units')->nullOnDelete();
            $table->foreignId('competency_element_id')->nullable()->constrained('competency_elements')->nullOnDelete();
            $table->foreignId('performance_criteria_id')->nullable()->constrained('performance_criteria')->nullOnDelete();
            $table->string('method', 50)->nullable();
            $table->string('result', 30)->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();

            $table->index('assessment_id');
            $table->index('assessment_instrument_id');
            $table->index('competency_unit_id');
            $table->index('competency_element_id');
            $table->index('performance_criteria_id');
            $table->index('result');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_items');
    }
};
