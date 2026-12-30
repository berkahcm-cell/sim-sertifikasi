<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_report_packages', function (Blueprint $table): void {
            $table->id();
            $table->string('package_number', 100)->nullable()->unique();
            $table->string('package_type', 60)->default('administrasi_kegiatan');
            $table->string('title', 200);
            $table->foreignId('assessment_schedule_id')->constrained('assessment_schedules')->cascadeOnDelete();
            $table->foreignId('tuk_id')->nullable()->constrained('tuks')->nullOnDelete();
            $table->foreignId('scheme_id')->nullable()->constrained('schemes')->nullOnDelete();
            $table->string('status', 30)->default('draft');
            $table->jsonb('snapshot')->nullable();
            $table->jsonb('warnings')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['assessment_schedule_id', 'package_type']);
            $table->index(['tuk_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_report_packages');
    }
};
