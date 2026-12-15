<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_execution_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_execution_id')->constrained('assessments')->cascadeOnDelete();
            $table->string('action', 60);
            $table->string('old_status', 30)->nullable();
            $table->string('new_status', 30)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->jsonb('metadata')->nullable();
            $table->timestamp('acted_at');
            $table->timestamps();

            $table->index('assessment_execution_id');
            $table->index('action');
            $table->index('acted_at');
            $table->index('actor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_execution_histories');
    }
};
