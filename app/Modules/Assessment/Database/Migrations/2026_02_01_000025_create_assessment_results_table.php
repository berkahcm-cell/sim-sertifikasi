<?php

use App\Enums\CompetencyResult;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('competency_unit_id')->nullable()->constrained('competency_units')->nullOnDelete();
            $table->foreignId('competency_element_id')->nullable()->constrained('competency_elements')->nullOnDelete();
            $table->string('result', 30)->default(CompetencyResult::Competent->value);
            $table->decimal('score', 5, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('assessed_by')->nullable()->constrained('assessors')->nullOnDelete();
            $table->timestamp('assessed_at')->nullable();
            $table->timestamps();

            $table->index('assessment_id');
            $table->index('competency_unit_id');
            $table->index('competency_element_id');
            $table->index('result');
            $table->index('assessed_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_results');
    }
};
