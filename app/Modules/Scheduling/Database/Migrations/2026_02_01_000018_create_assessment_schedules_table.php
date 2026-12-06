<?php

use App\Enums\ScheduleStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('schedule_number', 50)->unique();
            $table->foreignId('tuk_id')->constrained('tuks')->restrictOnDelete();
            $table->foreignId('scheme_id')->constrained('schemes')->restrictOnDelete();
            $table->string('title')->nullable();
            $table->date('assessment_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('status', 30)->default(ScheduleStatus::Unscheduled->value);
            $table->string('mode', 30)->nullable();
            $table->string('location')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('rescheduled_from_id')->nullable()->constrained('assessment_schedules')->nullOnDelete();
            $table->text('reschedule_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('tuk_id');
            $table->index('scheme_id');
            $table->index('assessment_date');
            $table->index('status');
            $table->index(['tuk_id', 'assessment_date']);
            $table->index(['scheme_id', 'assessment_date']);
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_schedules');
    }
};
