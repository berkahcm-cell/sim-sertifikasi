<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessor_assignment_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assignment_id')->constrained('schedule_assessors')->cascadeOnDelete();
            $table->string('old_status', 20)->nullable();
            $table->string('new_status', 20)->nullable();
            $table->string('action', 50);
            $table->text('notes')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acted_at');
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index(['assignment_id', 'acted_at']);
            $table->index('action');
            $table->index('actor_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessor_assignment_histories');
    }
};
