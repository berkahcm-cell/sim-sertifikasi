<?php

use App\Enums\CertificationDecisionReviewStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certification_decision_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('certification_decision_id')->constrained('certification_decisions')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_status', 30)->default(CertificationDecisionReviewStatus::Pending->value);
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index('certification_decision_id');
            $table->index('reviewer_id');
            $table->index('review_status');
            $table->index('reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('certification_decision_reviews');
    }
};
