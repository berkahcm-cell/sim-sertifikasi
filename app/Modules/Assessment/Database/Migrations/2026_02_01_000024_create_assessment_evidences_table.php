<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assessment_id')->constrained('assessments')->cascadeOnDelete();
            $table->foreignId('assessment_item_id')->nullable()->constrained('assessment_items')->nullOnDelete();
            $table->string('type', 30)->default('text');
            $table->string('title')->nullable();
            $table->text('content')->nullable();
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('captured_at')->nullable();
            $table->timestamps();

            $table->index('assessment_id');
            $table->index('assessment_item_id');
            $table->index('type');
            $table->index('uploaded_by');
        });

        // An evidence record must contain either text or an uploaded file.
        DB::statement(
            'ALTER TABLE assessment_evidences ADD CONSTRAINT assessment_evidences_content_or_file_check '
            .'CHECK (content IS NOT NULL OR file_path IS NOT NULL)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_evidences');
    }
};
