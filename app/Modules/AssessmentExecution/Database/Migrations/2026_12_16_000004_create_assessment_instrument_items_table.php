<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_instrument_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_instrument_section_id')->constrained('assessment_instrument_sections')->cascadeOnDelete();
            $table->string('item_code', 50);
            $table->text('question');
            $table->text('instruction')->nullable();
            $table->string('response_type', 30)->default('text');
            $table->jsonb('options')->nullable();
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('sequence')->default(0);
            $table->foreignId('related_competency_unit_id')->nullable()->constrained('competency_units')->nullOnDelete();
            $table->foreignId('related_competency_element_id')->nullable()->constrained('competency_elements')->nullOnDelete();
            $table->foreignId('related_performance_criteria_id')->nullable()->constrained('performance_criteria')->nullOnDelete();
            $table->timestamps();

            $table->unique(['assessment_instrument_section_id', 'item_code']);
            $table->index('response_type');
            $table->index('related_competency_unit_id');
            $table->index('related_competency_element_id');
            $table->index('related_performance_criteria_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_instrument_items');
    }
};
