<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_document_records', function (Blueprint $table): void {
            $table->id();
            $table->string('registry_key', 200)->unique();
            $table->string('document_type', 60);
            $table->string('document_number', 100)->nullable()->unique();
            $table->string('title', 200);
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 30)->default('draft');
            $table->foreignId('assessment_schedule_id')->nullable()->constrained('assessment_schedules')->nullOnDelete();
            $table->foreignId('tuk_id')->nullable()->constrained('tuks')->nullOnDelete();
            $table->foreignId('scheme_id')->nullable()->constrained('schemes')->nullOnDelete();
            $table->foreignId('mitra_id')->nullable()->constrained('mitras')->nullOnDelete();
            $table->foreignId('physical_document_template_id')->nullable()->constrained('physical_document_templates')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->text('revision_reason')->nullable();
            $table->unsignedInteger('print_count')->default(0);
            $table->jsonb('content')->nullable();
            $table->jsonb('source_snapshot')->nullable();
            $table->string('snapshot_hash', 64)->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();
            $table->index(['assessment_schedule_id', 'document_type']);
            $table->index(['status', 'document_type']);
            $table->index(['tuk_id', 'status']);
            $table->index(['scheme_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_document_records');
    }
};
