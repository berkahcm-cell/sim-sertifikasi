<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_execution_instruments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_execution_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('assessment_instrument_id')->constrained('assessment_instruments')->restrictOnDelete();
            $table->string('instrument_version', 20)->default('1.0');
            $table->jsonb('instrument_snapshot');
            $table->string('status', 30)->default('pending');
            $table->foreignId('filled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('filled_at')->nullable();
            $table->timestamps();

            $table->unique(['assessment_execution_id', 'assessment_instrument_id'], 'assessment_execution_instrument_unique');
            $table->index('assessment_instrument_id');
            $table->index('status');
            $table->index('filled_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_execution_instruments');
    }
};
