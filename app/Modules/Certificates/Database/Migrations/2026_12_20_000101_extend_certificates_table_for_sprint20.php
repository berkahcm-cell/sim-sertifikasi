<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sprint 20 memperluas tabel warisan `certificates` untuk siklus hidup digital:
 * token verifikasi publik, hash PDF immutable, snapshot, penangguhan/pencabutan,
 * penggantian, dan template versi.
 *
 * Unique index lama pada certification_decision_id diganti dengan partial unique
 * index yang hanya mengikat sertifikat berstatus aktif/terbit/ditangguhkan/
 * kedaluwarsa. Dengan demikian penggantian dapat menandai sertifikat lama
 * sebagai `replaced` lalu menerbitkan sertifikat baru dari keputusan yang sama
 * dalam satu transaksi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('certificates', function (Blueprint $table): void {
            $table->string('verification_token', 80)->nullable()->unique()->after('verification_code');
            $table->string('template_version', 20)->nullable()->after('certificate_template_id');
            $table->string('pdf_hash', 64)->nullable()->after('file_path');
            $table->timestamp('pdf_generated_at')->nullable()->after('pdf_hash');
            $table->text('suspension_reason')->nullable()->after('revocation_reason');
            $table->timestamp('suspended_at')->nullable()->after('suspension_reason');
            $table->foreignId('suspended_by')->nullable()->after('suspended_at')
                ->constrained('users')->nullOnDelete();
            $table->foreignId('revoked_by')->nullable()->after('revoked_at')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('activated_at')->nullable()->after('issued_at');
            $table->timestamp('expired_at')->nullable()->after('valid_until');
            $table->timestamp('replaced_at')->nullable()->after('expired_at');
            $table->foreignId('replacement_of_certificate_id')->nullable()->after('replaced_at')
                ->constrained('certificates')->nullOnDelete();
            $table->jsonb('snapshot')->nullable()->after('metadata');

            $table->index('suspended_by');
            $table->index('revoked_by');
            $table->index('replacement_of_certificate_id');
            $table->index('replaced_at');
        });

        // Setiap sertifikat warisan mendapat token acak baru; verification_code
        // lama tidak dipakai sebagai token karena tidak dijamin tidak dapat ditebak.
        DB::table('certificates')
            ->select(['id', 'verification_code'])
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    $token = bin2hex(random_bytes(24));

                    DB::table('certificates')
                        ->where('id', $row->id)
                        ->update([
                            'verification_token' => $token,
                            'verification_url' => rtrim((string) config('app.url'), '/').'/verify/'.$token,
                        ]);
                }
            });

        Schema::table('certificates', function (Blueprint $table): void {
            $table->dropUnique('certificates_certification_decision_id_unique');
        });

        DB::statement(
            'CREATE UNIQUE INDEX certificates_active_decision_unique '
            .'ON certificates (certification_decision_id) '
            ."WHERE status IN ('issued', 'active', 'suspended', 'expired')"
        );
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS certificates_active_decision_unique');

        Schema::table('certificates', function (Blueprint $table): void {
            $table->unique('certification_decision_id', 'certificates_certification_decision_id_unique');
            $table->dropIndex(['suspended_by']);
            $table->dropIndex(['revoked_by']);
            $table->dropIndex(['replacement_of_certificate_id']);
            $table->dropIndex(['replaced_at']);
            $table->dropConstrainedForeignId('suspended_by');
            $table->dropConstrainedForeignId('revoked_by');
            $table->dropConstrainedForeignId('replacement_of_certificate_id');
            $table->dropUnique(['verification_token']);
            $table->dropColumn([
                'verification_token',
                'template_version',
                'pdf_hash',
                'pdf_generated_at',
                'suspension_reason',
                'suspended_at',
                'activated_at',
                'expired_at',
                'replaced_at',
                'snapshot',
            ]);
        });
    }
};
