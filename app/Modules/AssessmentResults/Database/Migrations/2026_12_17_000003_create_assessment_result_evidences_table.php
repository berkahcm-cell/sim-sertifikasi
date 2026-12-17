<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel penghubung antara penilaian KUK dan bukti asesmen Sprint 17.
 * Berkas bukti tidak digandakan; hanya referensi yang disimpan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_result_evidences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('assessment_result_detail_id')->constrained('assessment_result_details')->cascadeOnDelete();
            $table->foreignId('assessment_evidence_id')->constrained('assessment_evidences')->cascadeOnDelete();
            $table->text('relevance_notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['assessment_result_detail_id', 'assessment_evidence_id'], 'assessment_result_evidence_unique');
            $table->index('assessment_evidence_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_result_evidences');
    }
};
