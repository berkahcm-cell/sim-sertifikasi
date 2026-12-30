<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_document_signatories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('physical_document_record_id')->constrained('physical_document_records')->cascadeOnDelete();
            $table->string('role_label', 120);
            $table->string('position', 160)->nullable();
            $table->string('name', 180)->nullable();
            $table->string('organization', 180)->nullable();
            $table->text('authorization_note')->nullable();
            $table->boolean('is_manual')->default(true);
            $table->timestamp('approved_at')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();
            $table->index(['physical_document_record_id', 'sort_order'], 'physical_doc_signatories_doc_order_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_document_signatories');
    }
};
