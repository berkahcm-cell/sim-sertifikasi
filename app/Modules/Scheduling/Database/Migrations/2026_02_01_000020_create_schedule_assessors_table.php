<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_assessors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_schedule_id')->constrained('assessment_schedules')->cascadeOnDelete();
            $table->foreignId('assessor_id')->constrained('assessors')->cascadeOnDelete();
            $table->string('role', 30)->default('member');
            $table->timestamp('assigned_at')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['assessment_schedule_id', 'assessor_id']);
            $table->index('assessor_id');
            $table->index('assigned_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_assessors');
    }
};
