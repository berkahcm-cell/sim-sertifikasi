<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_document_checklists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_schedule_id')->constrained('assessment_schedules')->cascadeOnDelete();
            $table->string('checklist_type', 60)->default('administrasi_kegiatan');
            $table->string('title', 200);
            $table->foreignId('scheme_id')->nullable()->constrained('schemes')->nullOnDelete();
            $table->string('activity_type', 60)->nullable();
            $table->string('status', 30)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['assessment_schedule_id', 'checklist_type'], 'physical_checklists_schedule_type_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_document_checklists');
    }
};
