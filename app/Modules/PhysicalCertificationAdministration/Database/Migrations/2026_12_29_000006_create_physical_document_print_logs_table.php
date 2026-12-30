<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_document_print_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('physical_document_record_id')->nullable()->constrained('physical_document_records')->nullOnDelete();
            $table->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_role', 40)->nullable();
            $table->foreignId('tuk_id')->nullable()->constrained('tuks')->nullOnDelete();
            $table->foreignId('assessment_schedule_id')->nullable()->constrained('assessment_schedules')->nullOnDelete();
            $table->string('document_type', 60)->nullable();
            $table->string('document_number', 100)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->string('format', 30)->default('html');
            $table->string('purpose', 30)->default('print');
            $table->unsignedInteger('copies')->default(1);
            $table->timestamp('printed_at')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();
            $table->index(['assessment_schedule_id', 'printed_at']);
            $table->index(['tuk_id', 'printed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_document_print_logs');
    }
};
