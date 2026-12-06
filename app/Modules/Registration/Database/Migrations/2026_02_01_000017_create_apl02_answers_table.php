<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apl02_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('apl02_form_id')->constrained('apl02_forms')->cascadeOnDelete();
            $table->foreignId('competency_unit_id')->nullable()->constrained('competency_units')->nullOnDelete();
            $table->foreignId('competency_element_id')->nullable()->constrained('competency_elements')->nullOnDelete();
            $table->foreignId('performance_criteria_id')->nullable()->constrained('performance_criteria')->nullOnDelete();
            $table->string('self_assessment', 30)->nullable();
            $table->text('evidence_notes')->nullable();
            $table->text('assessor_notes')->nullable();
            $table->timestamps();

            $table->unique(['apl02_form_id', 'performance_criteria_id']);
            $table->index('apl02_form_id');
            $table->index('competency_unit_id');
            $table->index('competency_element_id');
            $table->index('performance_criteria_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apl02_answers');
    }
};
