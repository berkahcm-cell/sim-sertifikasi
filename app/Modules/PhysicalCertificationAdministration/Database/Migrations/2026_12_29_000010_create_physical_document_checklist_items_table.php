<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_document_checklist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('physical_document_checklist_id')->constrained('physical_document_checklists')->cascadeOnDelete();
            $table->string('category', 20);
            $table->string('label', 220);
            $table->text('description')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('is_completed')->default(false);
            $table->foreignId('physical_document_record_id')->nullable()->constrained('physical_document_records')->nullOnDelete();
            $table->unsignedInteger('sort_order')->default(1);
            $table->text('notes')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['physical_document_checklist_id', 'category'], 'physical_checklist_items_list_cat_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_document_checklist_items');
    }
};
