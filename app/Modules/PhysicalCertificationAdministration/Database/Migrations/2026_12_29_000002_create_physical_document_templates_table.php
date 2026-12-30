<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('physical_document_templates', function (Blueprint $table): void {
            $table->id();
            $table->string('category', 40);
            $table->string('name', 180);
            $table->string('code', 80)->unique();
            $table->string('document_type', 60)->nullable();
            $table->string('version', 30)->default('1.0');
            $table->date('effective_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->text('source_reference')->nullable();
            $table->string('kind', 30)->default('internal_lsp');
            $table->string('file_path')->nullable();
            $table->string('original_name')->nullable();
            $table->string('mime_type', 120)->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->string('checksum', 64)->nullable();
            $table->jsonb('change_history')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
            $table->index(['document_type', 'is_active']);
            $table->index(['kind', 'category']);
        });

        // Template internal bawaan; bukan format resmi BNSP dan tanpa nomor formulir karangan.
        $now = now();
        $rows = [];
        foreach (\App\Modules\PhysicalCertificationAdministration\Support\DocumentType::cases() as $type) {
            $rows[] = [
                'category' => match ($type) {
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::DaftarHadirAsesi,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::DaftarHadirAsesor,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::DaftarHadirPenyelenggara => 'attendance',
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::BeritaAcaraPelaksanaan,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::BeritaAcaraVerifikasi => 'minutes',
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::RekapHasilAsesmen,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::RekapKeputusanSertifikasi,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::DaftarKelengkapanAdministrasi => 'recap',
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::SuratTugasAsesor,
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::SuratKeteranganTuk => 'letter',
                    \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::KeputusanPelaksanaan => 'report',
                    default => 'internal_lsp',
                },
                'name' => 'Template Internal - '.$type->shortLabel(),
                'code' => 'INT-'.strtoupper(str_replace('_', '-', $type->value)),
                'document_type' => $type->value,
                'version' => '1.0',
                'effective_date' => null,
                'is_active' => true,
                'source_reference' => 'Template internal LSP KOMSINDO; bukan dokumen resmi BNSP.',
                'kind' => 'internal_lsp',
                'change_history' => json_encode([['version' => '1.0', 'note' => 'Template internal awal.', 'at' => $now->toDateTimeString()]]),
                'is_locked' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('physical_document_templates')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_document_templates');
    }
};
