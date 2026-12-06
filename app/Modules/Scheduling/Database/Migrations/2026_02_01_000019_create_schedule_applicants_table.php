<?php

use App\Enums\ScheduleApplicantStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_applicants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_schedule_id')->constrained('assessment_schedules')->cascadeOnDelete();
            $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
            // Denormalized applicant reference to support direct belongsToMany queries.
            $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
            $table->string('status', 30)->default(ScheduleApplicantStatus::Scheduled->value);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['assessment_schedule_id', 'registration_id']);
            $table->unique(['assessment_schedule_id', 'applicant_id']);
            $table->index('registration_id');
            $table->index('applicant_id');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_applicants');
    }
};
