<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignment_requirements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_schedule_id')->unique()->constrained('assessment_schedules')->cascadeOnDelete();
            $table->unsignedInteger('minimum_assessor_count')->default(1);
            $table->boolean('required_lead_assessor')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignment_requirements');
    }
};
