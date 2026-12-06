<?php

use App\Enums\RecommendationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessor_recommendations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->unique()->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('assessor_id')->nullable()->constrained('assessors')->nullOnDelete();
            $table->string('recommendation', 40)->default(RecommendationStatus::Pending->value);
            $table->text('summary')->nullable();
            $table->text('justification')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('locked_at')->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index('assessor_id');
            $table->index('recommendation');
            $table->index('submitted_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessor_recommendations');
    }
};
