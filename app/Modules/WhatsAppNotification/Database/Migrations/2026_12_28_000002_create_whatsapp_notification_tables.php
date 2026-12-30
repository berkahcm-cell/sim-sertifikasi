<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('whatsapp_message_templates')) {
            Schema::create('whatsapp_message_templates', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 150);
                $table->string('category', 60);
                $table->string('subject', 180)->nullable();
                $table->text('body');
                $table->jsonb('allowed_placeholders')->default('[]');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique('name');
                $table->index(['category', 'is_active']);
            });
        }

        if (! Schema::hasTable('whatsapp_notification_logs')) {
            Schema::create('whatsapp_notification_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('applicant_id')->constrained('applicants')->cascadeOnDelete();
                $table->foreignId('registration_id')->constrained('registrations')->cascadeOnDelete();
                $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('assessor_id')->nullable()->constrained('assessors')->nullOnDelete();
                $table->string('sender_role', 40);
                $table->string('sender_phone_snapshot', 30)->nullable();
                $table->string('recipient_phone_snapshot', 30)->nullable();
                $table->foreignId('template_id')->nullable()->constrained('whatsapp_message_templates')->nullOnDelete();
                $table->text('message_body');
                $table->string('status', 30)->default('draft');
                $table->timestamp('prepared_at')->nullable();
                $table->timestamp('opened_at')->nullable();
                $table->timestamp('confirmed_sent_at')->nullable();
                $table->text('confirmation_note')->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestamps();

                $table->index(['registration_id', 'status']);
                $table->index(['applicant_id', 'created_at']);
                $table->index(['sender_user_id', 'created_at']);
                $table->index(['status', 'created_at']);
                $table->index('prepared_at');
            });
        }

        $this->seedDefaultTemplates();
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_notification_logs');
        Schema::dropIfExists('whatsapp_message_templates');
    }

    private function seedDefaultTemplates(): void
    {
        if (DB::table('whatsapp_message_templates')->count() > 0) {
            return;
        }

        $now = Carbon::now();

        foreach ($this->templates() as $template) {
            DB::table('whatsapp_message_templates')->insert([
                'name' => $template['name'],
                'category' => $template['category'],
                'subject' => $template['subject'],
                'body' => $template['body'],
                'allowed_placeholders' => json_encode($template['allowed_placeholders'], JSON_THROW_ON_ERROR),
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * @return list<array{name: string, category: string, subject: string, body: string, allowed_placeholders: list<string>}>
     */
    private function templates(): array
    {
        return [
            [
                'name' => 'Pendaftaran diterima',
                'category' => 'pendaftaran',
                'subject' => 'Pendaftaran sertifikasi diterima',
                'body' => "Halo {nama_asesi},\n\nPendaftaran Anda dengan nomor {nomor_pendaftaran} untuk skema {nama_skema} telah kami terima. Status pendaftaran saat ini: {status_aplikasi}.\n\nSilakan lanjutkan proses sesuai arahan LSP Komsindo. Terima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'status_aplikasi'],
            ],
            [
                'name' => 'Permintaan perbaikan APL-01',
                'category' => 'apl_01',
                'subject' => 'APL-01 perlu perbaikan',
                'body' => "Halo {nama_asesi},\n\nFormulir APL-01 untuk pendaftaran {nomor_pendaftaran} skema {nama_skema} masih memerlukan perbaikan. Status APL-01: {status_apl01}.\n\nSilakan periksa dan lengkapi formulir pada aplikasi SIM-SERTI KOMSINDO. Terima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'status_apl01'],
            ],
            [
                'name' => 'APL-01 diterima',
                'category' => 'apl_01',
                'subject' => 'APL-01 diterima',
                'body' => "Halo {nama_asesi},\n\nFormulir APL-01 untuk pendaftaran {nomor_pendaftaran} skema {nama_skema} telah kami terima dan diverifikasi. Status APL-01: {status_apl01}.\n\nTerima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'status_apl01'],
            ],
            [
                'name' => 'Pengisian APL-02',
                'category' => 'apl_02',
                'subject' => 'Silakan mengisi APL-02',
                'body' => "Halo {nama_asesi},\n\nSilakan mengisi formulir APL-02 (asesmen mandiri) untuk pendaftaran {nomor_pendaftaran} skema {nama_skema}. Status APL-02 saat ini: {status_apl02}.\n\nTerima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'status_apl02'],
            ],
            [
                'name' => 'Permintaan revisi APL-02',
                'category' => 'apl_02',
                'subject' => 'APL-02 perlu revisi',
                'body' => "Halo {nama_asesi},\n\nFormulir APL-02 untuk pendaftaran {nomor_pendaftaran} skema {nama_skema} memerlukan revisi. Status APL-02: {status_apl02}.\n\nSilakan perbaiki pada aplikasi SIM-SERTI KOMSINDO. Terima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'status_apl02'],
            ],
            [
                'name' => 'Dokumen administrasi perlu dilengkapi',
                'category' => 'administrasi',
                'subject' => 'Kelengkapan dokumen administrasi',
                'body' => "Halo {nama_asesi},\n\nDokumen administrasi untuk pendaftaran {nomor_pendaftaran} skema {nama_skema} masih perlu dilengkapi. Status pendaftaran: {status_aplikasi}.\n\nSilakan lengkapi melalui aplikasi SIM-SERTI KOMSINDO. Terima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'status_aplikasi'],
            ],
            [
                'name' => 'Jadwal uji kompetensi',
                'category' => 'penjadwalan',
                'subject' => 'Informasi jadwal uji kompetensi',
                'body' => "Halo {nama_asesi},\n\nJadwal uji kompetensi untuk pendaftaran {nomor_pendaftaran} skema {nama_skema} telah ditetapkan:\n\nTanggal: {tanggal_uji}\nWaktu: {waktu_uji}\nLokasi: {lokasi_uji}\nTUK: {nama_tuk}\nAsesor: {nama_asesor}\n\nMohon hadir tepat waktu. Terima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'nama_tuk', 'tanggal_uji', 'waktu_uji', 'lokasi_uji', 'nama_asesor'],
            ],
            [
                'name' => 'Pengingat pelaksanaan uji',
                'category' => 'asesmen',
                'subject' => 'Pengingat pelaksanaan uji kompetensi',
                'body' => "Halo {nama_asesi},\n\nPengingat pelaksanaan uji kompetensi untuk pendaftaran {nomor_pendaftaran} skema {nama_skema} pada {tanggal_uji} pukul {waktu_uji} di {lokasi_uji}.\n\nTerima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'tanggal_uji', 'waktu_uji', 'lokasi_uji', 'nama_tuk', 'nama_asesor'],
            ],
            [
                'name' => 'Informasi persiapan asesmen',
                'category' => 'asesmen',
                'subject' => 'Persiapan asesmen',
                'body' => "Halo {nama_asesi},\n\nPersiapan asesmen untuk pendaftaran {nomor_pendaftaran} skema {nama_skema} dapat Anda lakukan menjelang jadwal pada {tanggal_uji} pukul {waktu_uji} di {lokasi_uji}.\n\nTerima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'tanggal_uji', 'waktu_uji', 'lokasi_uji', 'nama_tuk', 'nama_asesor'],
            ],
            [
                'name' => 'Informasi pelaksanaan asesmen',
                'category' => 'asesmen',
                'subject' => 'Informasi pelaksanaan asesmen',
                'body' => "Halo {nama_asesi},\n\nPelaksanaan asesmen untuk pendaftaran {nomor_pendaftaran} skema {nama_skema} berlangsung pada {tanggal_uji} pukul {waktu_uji} di {lokasi_uji}. Status asesmen: {status_asesmen}.\n\nTerima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'tanggal_uji', 'waktu_uji', 'lokasi_uji', 'nama_asesor', 'status_asesmen'],
            ],
            [
                'name' => 'Informasi tindak lanjut hasil asesmen',
                'category' => 'asesmen',
                'subject' => 'Tindak lanjut hasil asesmen',
                'body' => "Halo {nama_asesi},\n\nStatus asesmen untuk pendaftaran {nomor_pendaftaran} skema {nama_skema} saat ini: {status_asesmen}. Status laporan hasil: {status_asesmen}.\n\nKeputusan sertifikasi mengikuti proses yang berlaku di LSP Komsindo. Terima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'status_asesmen', 'nama_asesor'],
            ],
            [
                'name' => 'Informasi keputusan sertifikasi',
                'category' => 'keputusan',
                'subject' => 'Informasi keputusan sertifikasi',
                'body' => "Halo {nama_asesi},\n\nKeputusan sertifikasi untuk pendaftaran {nomor_pendaftaran} skema {nama_skema}: {status_keputusan}.\n\nSilakan cek detail melalui aplikasi SIM-SERTI KOMSINDO. Terima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'status_keputusan'],
            ],
            [
                'name' => 'Sertifikat telah diterbitkan',
                'category' => 'sertifikat',
                'subject' => 'Sertifikat telah diterbitkan',
                'body' => "Halo {nama_asesi},\n\nSertifikat untuk pendaftaran {nomor_pendaftaran} skema {nama_skema} telah diterbitkan dengan nomor {nomor_sertifikat}.\n\nSilakan unduh dan verifikasi melalui aplikasi SIM-SERTI KOMSINDO. Terima kasih.",
                'allowed_placeholders' => ['nama_asesi', 'nomor_pendaftaran', 'nama_skema', 'nomor_sertifikat', 'status_keputusan'],
            ],
        ];
    }
};
