<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_instrument_responses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_execution_instrument_id')->constrained('assessment_execution_instruments')->cascadeOnDelete();
            $table->foreignId('assessment_instrument_item_id')->nullable()->constrained('assessment_instrument_items')->nullOnDelete();
            $table->jsonb('item_snapshot');
            $table->jsonb('response_value')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('filled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('filled_at')->nullable();
            $table->timestamps();

            $table->unique(['assessment_execution_instrument_id', 'assessment_instrument_item_id'], 'assessment_instrument_response_unique');
            $table->index('assessment_instrument_item_id');
            $table->index('filled_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_instrument_responses');
    }
};
