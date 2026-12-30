<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_document_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('physical_document_record_id')->constrained('physical_document_records')->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->string('status', 30);
            $table->string('document_number', 100)->nullable();
            $table->jsonb('content')->nullable();
            $table->string('snapshot_hash', 64)->nullable();
            $table->text('revision_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['physical_document_record_id', 'version'], 'physical_doc_versions_doc_version_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_document_versions');
    }
};
