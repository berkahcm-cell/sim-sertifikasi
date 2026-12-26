<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_admin_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('registry_key', 200)->unique();
            $table->string('document_type', 60);
            $table->string('document_number', 100)->nullable()->unique();
            $table->string('title', 200);
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 30)->default('draft');
            $table->foreignId('assessment_schedule_id')->nullable()->constrained('assessment_schedules')->nullOnDelete();
            $table->foreignId('registration_id')->nullable()->constrained('registrations')->nullOnDelete();
            $table->foreignId('applicant_id')->nullable()->constrained('applicants')->nullOnDelete();
            $table->foreignId('tuk_id')->nullable()->constrained('tuks')->nullOnDelete();
            $table->foreignId('scheme_id')->nullable()->constrained('schemes')->nullOnDelete();
            $table->foreignId('assessor_id')->nullable()->constrained('assessors')->nullOnDelete();
            $table->foreignId('assessment_admin_template_id')->nullable()->constrained('assessment_admin_templates')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('print_count')->default(0);
            $table->timestamp('first_printed_at')->nullable();
            $table->timestamp('last_printed_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('revision_of_id')->nullable()->constrained('assessment_admin_documents')->nullOnDelete();
            $table->text('revision_reason')->nullable();
            $table->string('source_type', 100)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('content_hash', 64)->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index(['document_type', 'status']);
            $table->index('assessment_schedule_id');
            $table->index('tuk_id');
            $table->index('scheme_id');
            $table->index('created_by');
            $table->index('created_at');
            $table->index(['source_type', 'source_id']);
        });

        Schema::create('assessment_admin_document_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_admin_document_id')->constrained('assessment_admin_documents')->cascadeOnDelete();
            $table->string('action', 40);
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30)->nullable();
            $table->unsignedInteger('version')->nullable();
            $table->text('reason')->nullable();
            $table->jsonb('snapshot')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['assessment_admin_document_id', 'created_at']);
            $table->index('action');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_admin_document_histories');
        Schema::dropIfExists('assessment_admin_documents');
    }
};
