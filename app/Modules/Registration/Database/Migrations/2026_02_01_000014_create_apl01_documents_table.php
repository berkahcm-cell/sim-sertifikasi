<?php

use App\Enums\DocumentStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apl01_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('registration_id')->constrained('registrations')->restrictOnDelete();
            $table->foreignId('apl01_form_id')->nullable()->constrained('apl01_forms')->nullOnDelete();
            $table->string('document_type', 50);
            $table->string('title')->nullable();
            $table->string('file_path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->string('checksum', 64)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_current')->default(true);
            $table->string('status', 30)->default(DocumentStatus::Pending->value);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['registration_id', 'document_type', 'version']);
            $table->index('registration_id');
            $table->index('apl01_form_id');
            $table->index('document_type');
            $table->index('status');
            $table->index('is_current');
            $table->index('uploaded_by');
            $table->index(['registration_id', 'document_type', 'is_current']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apl01_documents');
    }
};
