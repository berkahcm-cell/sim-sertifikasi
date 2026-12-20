<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('certificate_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('organization_name');
            $table->text('organization_address')->nullable();
            $table->string('organization_contact')->nullable();
            $table->string('organization_website')->nullable();
            $table->string('organization_code', 50)->default('KOMSINDO');
            $table->unsignedSmallInteger('default_validity_years')->default(3);
            $table->string('number_format', 150)->default('KOMSINDO/{scheme}/{year}/{sequence}');
            $table->unsignedSmallInteger('number_sequence_length')->default(6);
            $table->string('number_reset_policy', 20)->default('yearly');
            $table->text('verification_notice')->nullable();
            $table->foreignId('default_template_id')->nullable()
                ->constrained('certificate_templates')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('default_template_id');
            $table->index('updated_by');
        });

        $config = config('sim_serti');
        $defaultTemplateId = DB::table('certificate_templates')
            ->where('code', 'DEFAULT')
            ->value('id');

        DB::table('certificate_settings')->insert([
            'organization_name' => (string) ($config['certificate_organization_name'] ?? 'LSP Komsindo'),
            'organization_address' => (string) ($config['certificate_organization_address'] ?? 'Alamat LSP belum diatur.'),
            'organization_contact' => (string) ($config['certificate_organization_contact'] ?? 'Kontak LSP belum diatur.'),
            'organization_website' => (string) ($config['certificate_organization_website'] ?? ''),
            'organization_code' => (string) ($config['certificate_organization_code'] ?? 'KOMSINDO'),
            'default_validity_years' => (int) ($config['certificate_default_validity_years'] ?? 3),
            'number_format' => (string) ($config['certificate_number_format'] ?? 'KOMSINDO/{scheme}/{year}/{sequence}'),
            'number_sequence_length' => (int) ($config['certificate_number_sequence_length'] ?? 6),
            'number_reset_policy' => (string) ($config['certificate_number_reset_policy'] ?? 'yearly'),
            'verification_notice' => (string) ($config['certificate_verification_notice'] ?? 'Halaman verifikasi hanya menampilkan ringkasan status sertifikat.'),
            'default_template_id' => $defaultTemplateId,
            'updated_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('certificate_settings');
    }
};
