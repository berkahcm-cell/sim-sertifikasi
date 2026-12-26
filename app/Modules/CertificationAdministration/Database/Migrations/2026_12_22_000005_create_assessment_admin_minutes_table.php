<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_admin_minutes', function (Blueprint $table): void {
            $table->id();
            $table->string('minutes_number', 100)->nullable()->unique();
            $table->foreignId('assessment_schedule_id')->constrained('assessment_schedules')->cascadeOnDelete();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 30)->default('draft');
            $table->boolean('is_current')->default(true);
            $table->string('title', 200);
            $table->date('meeting_date')->nullable();
            $table->string('venue', 255)->nullable();
            $table->string('tuk_name_snapshot', 200)->nullable();
            $table->text('tuk_address_snapshot')->nullable();
            $table->string('scheme_name_snapshot', 200)->nullable();
            $table->string('scheme_version_snapshot', 50)->nullable();
            $table->jsonb('assessor_summary_snapshot')->nullable();
            $table->jsonb('participant_snapshot')->nullable();
            $table->unsignedInteger('registered_count')->default(0);
            $table->unsignedInteger('present_count')->default(0);
            $table->unsignedInteger('absent_count')->default(0);
            $table->unsignedInteger('late_count')->default(0);
            $table->unsignedInteger('excused_count')->default(0);
            $table->unsignedInteger('unconfirmed_count')->default(0);
            $table->text('summary')->nullable();
            $table->text('obstacles')->nullable();
            $table->text('special_notes')->nullable();
            $table->foreignId('prepared_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('revision_of_id')->nullable()->constrained('assessment_admin_minutes')->nullOnDelete();
            $table->text('revision_reason')->nullable();
            $table->string('content_hash', 64)->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['assessment_schedule_id', 'is_current']);
            $table->index('status');
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_admin_minutes');
    }
};
