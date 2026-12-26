<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_admin_print_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('document_type', 60);
            $table->string('document_number', 100)->nullable();
            $table->foreignId('assessment_admin_document_id')->nullable()->constrained('assessment_admin_documents')->nullOnDelete();
            $table->foreignId('assessment_schedule_id')->nullable()->constrained('assessment_schedules')->nullOnDelete();
            $table->foreignId('registration_id')->nullable()->constrained('registrations')->nullOnDelete();
            $table->foreignId('applicant_id')->nullable()->constrained('applicants')->nullOnDelete();
            $table->foreignId('tuk_id')->nullable()->constrained('tuks')->nullOnDelete();
            $table->foreignId('scheme_id')->nullable()->constrained('schemes')->nullOnDelete();
            $table->foreignId('assessor_id')->nullable()->constrained('assessors')->nullOnDelete();
            $table->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 20)->default('print');
            $table->string('format', 20)->default('html');
            $table->string('ip_address', 64)->nullable();
            $table->text('user_agent')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['document_type', 'created_at']);
            $table->index('printed_by');
            $table->index('tuk_id');
            $table->index('scheme_id');
            $table->index('assessment_schedule_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_admin_print_logs');
    }
};
