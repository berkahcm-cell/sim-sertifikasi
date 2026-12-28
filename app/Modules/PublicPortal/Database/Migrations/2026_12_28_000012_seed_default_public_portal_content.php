<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now('Asia/Jakarta');

        $guides = [
            [
                'title' => 'Registrasi Akun Asesi',
                'slug' => 'registrasi-akun',
                'category' => 'Akun',
                'summary' => 'Membuat akun Asesi melalui halaman registrasi publik dan mengaktifkannya melalui verifikasi email.',
                'content' => '<p>Akun Asesi dibuat melalui halaman <strong>Registrasi Asesi</strong> di <code>/register/asesi</code>. Proses ini hanya membuat akun, bukan pendaftaran sertifikasi.</p><ol><li>Buka halaman Registrasi Asesi dari menu portal.</li><li>Isi nama lengkap, NIK 16 digit, email aktif, nomor kontak, dan kata sandi.</li><li>Kirim formulir. Sistem membuat permintaan registrasi berstatus menunggu verifikasi.</li><li>Periksa email dan klik tautan verifikasi yang dikirim sistem.</li><li>Setelah email terverifikasi, akun aktif dan dapat digunakan untuk login pertama.</li></ol><p>Jika email belum diterima, buka halaman status registrasi dan periksa kembali alamat email yang digunakan.</p>',
                'video_url' => null,
                'sort_order' => 10,
            ],
            [
                'title' => 'Login Aplikasi',
                'slug' => 'login-aplikasi',
                'category' => 'Akun',
                'summary' => 'Masuk ke aplikasi, memulihkan kata sandi, dan mengatasi kendala login.',
                'content' => '<p>Buka halaman <strong>Login</strong> di <code>/login</code>, lalu masukkan email dan kata sandi yang telah terdaftar.</p><ul><li>Gunakan tautan <em>Lupa kata sandi</em> untuk meminta tautan reset melalui email.</li><li>Akun yang belum memverifikasi email harus diselesaikan melalui tautan verifikasi.</li><li>Jika akun dinonaktifkan, hubungi Admin LSP melalui kontak resmi pada footer.</li></ul>',
                'video_url' => null,
                'sort_order' => 20,
            ],
            [
                'title' => 'Melengkapi Profil Asesi',
                'slug' => 'melengkapi-profil',
                'category' => 'Profil',
                'summary' => 'Mengisi data pribadi, identitas, pendidikan, pekerjaan, kontak, dan dokumen profil.',
                'content' => '<p>Setelah login, buka menu <strong>Profil Saya</strong> atau halaman <code>/asesi/profil</code>. Lengkapi data pribadi, identitas, pendidikan, pekerjaan, dan kontak.</p><ul><li>Unggah dokumen profil yang diminta pada bagian dokumen.</li><li>Perubahan data identitas dikirim sebagai permintaan perubahan untuk ditinjau Admin LSP.</li><li>Simpan perubahan dan perhatikan pesan validasi bila ada isian yang belum lengkap.</li></ul>',
                'video_url' => null,
                'sort_order' => 30,
            ],
            [
                'title' => 'Memilih Skema Sertifikasi',
                'slug' => 'memilih-skema',
                'category' => 'Pendaftaran',
                'summary' => 'Melihat skema publik, membaca persyaratan, lalu mengirim pendaftaran sertifikasi.',
                'content' => '<p>Lihat daftar skema aktif dan terpublikasi melalui menu <strong>Informasi Skema Sertifikasi</strong> di <code>/skema-sertifikasi</code>. Baca deskripsi, unit kompetensi, dan dokumen persyaratan sebelum mendaftar.</p><ol><li>Dari halaman skema, klik <strong>Daftar Sertifikasi</strong> atau buka menu <strong>Pendaftaran Saya</strong> di akun Asesi.</li><li>Pilih skema, Mitra, dan TUK yang tersedia pada formulir pendaftaran baru.</li><li>Simpan draf, periksa kembali data, lalu kirim pendaftaran.</li></ol>',
                'video_url' => null,
                'sort_order' => 40,
            ],
            [
                'title' => 'Mengisi Formulir APL-01',
                'slug' => 'mengisi-apl01',
                'category' => 'Formulir',
                'summary' => 'Melengkapi formulir permohonan sertifikasi, mengunggah persyaratan, dan mengajukan revisi.',
                'content' => '<p>Buka formulir APL-01 dari detail pendaftaran Anda pada menu <strong>Pendaftaran Saya</strong>.</p><ol><li>Buka halaman APL-01 untuk pendaftaran terpilih.</li><li>Isi data yang diminta dan unggah dokumen persyaratan sesuai daftar.</li><li>Simpan draf bila belum selesai.</li><li>Ajukan formulir setelah semua persyaratan lengkap.</li><li>Bila Admin meminta revisi, perbaiki data atau dokumen lalu ajukan kembali.</li></ol>',
                'video_url' => null,
                'sort_order' => 50,
            ],
            [
                'title' => 'Mengisi Formulir APL-02 (Asesmen Mandiri)',
                'slug' => 'mengisi-apl02',
                'category' => 'Formulir',
                'summary' => 'Mengisi asesmen mandiri per unit kompetensi dan melampirkan bukti pendukung.',
                'content' => '<p>Buka menu <strong>Formulir APL-02</strong> dari pendaftaran Anda. Bacalah unit kompetensi dan kriteria unjuk kerja yang ditampilkan.</p><ol><li>Pilih <strong>K</strong> (Kompeten) atau <strong>BK</strong> (Belum Kompeten) untuk setiap kriteria sesuai kemampuan Anda.</li><li>Lampirkan bukti pendukung pada jawaban yang memerlukan bukti.</li><li>Simpan draf secara berkala.</li><li>Kirim formulir setelah seluruh bagian terisi.</li></ol>',
                'video_url' => null,
                'sort_order' => 60,
            ],
            [
                'title' => 'Memantau Jadwal Asesmen',
                'slug' => 'memantau-jadwal',
                'category' => 'Asesmen',
                'summary' => 'Melihat status administrasi, jadwal, lokasi, dan waktu asesmen pada akun Asesi.',
                'content' => '<p>Pantau status administrasi pendaftaran pada menu <strong>Pendaftaran Saya</strong> dan jadwal asesmen pada menu <strong>Jadwal Asesmen Saya</strong> (<code>/asesi/jadwal-asesmen</code>).</p><ul><li>Periksa tanggal, jam, nama TUK, dan lokasi asesmen.</li><li>Perhatikan perubahan jadwal yang diumumkan melalui akun dan notifikasi.</li><li>Jadwal publik juga dapat dilihat tanpa login melalui menu <strong>Jadwal Uji Kompetensi</strong>.</li></ul>',
                'video_url' => null,
                'sort_order' => 70,
            ],
            [
                'title' => 'Mengikuti Asesmen',
                'slug' => 'mengikuti-asesmen',
                'category' => 'Asesmen',
                'summary' => 'Persiapan, mengikuti instruksi asesor, dan menyampaikan bukti kompetensi.',
                'content' => '<p>Datang sesuai jadwal yang tercantum pada menu Jadwal Asesmen Saya. Siapkan dokumen identitas dan bukti kompetensi yang relevan.</p><ul><li>Ikuti instruksi asesor selama proses asesmen.</li><li>Sampaikan bukti kompetensi dan tanggapan terhadap pertanyaan asesor.</li><li>Informasi pelaksanaan dan hasil hanya dapat dilihat sesuai hak akses akun Anda.</li></ul>',
                'video_url' => null,
                'sort_order' => 80,
            ],
            [
                'title' => 'Melihat Keputusan Sertifikasi',
                'slug' => 'keputusan-sertifikasi',
                'category' => 'Hasil',
                'summary' => 'Memahami status keputusan sertifikasi dan mengunduh sertifikat yang telah diterbitkan.',
                'content' => '<p>Keputusan sertifikasi yang telah dipublikasikan kepada Asesi dapat dilihat melalui menu <strong>Hasil Asesmen</strong> dan <strong>Keputusan Sertifikasi</strong> pada akun Asesi.</p><ul><li>Status <strong>Kompeten</strong> berarti Asesi dinyatakan memenuhi seluruh kriteria kompetensi.</li><li>Status <strong>Belum Kompeten</strong> berarti masih terdapat kriteria yang belum terpenuhi.</li><li>Jika sertifikat telah diterbitkan, buka menu <strong>Sertifikat</strong> untuk mengunduh berkas resmi.</li></ul>',
                'video_url' => null,
                'sort_order' => 90,
            ],
            [
                'title' => 'Memverifikasi Sertifikat',
                'slug' => 'memverifikasi-sertifikat',
                'category' => 'Verifikasi',
                'summary' => 'Memeriksa keabsahan sertifikat melalui nomor sertifikat atau pemindaian QR Code.',
                'content' => '<p>Buka halaman <strong>Cek Sertifikat</strong> di <code>/cek-sertifikat</code>. Anda dapat memasukkan nomor sertifikat secara manual atau memindai QR Code pada sertifikat.</p><ol><li>Masukkan nomor sertifikat, atau pindai QR Code dengan kamera perangkat.</li><li>Periksa status validitas: Aktif, Kedaluwarsa, Ditangguhkan, Dicabut, atau Tidak ditemukan.</li><li>Halaman verifikasi hanya menampilkan ringkasan status tanpa NIK, alamat, kontak, atau dokumen pribadi.</li></ol><p>QR Code adalah tautan verifikasi, bukan tanda tangan digital.</p>',
                'video_url' => null,
                'sort_order' => 100,
            ],
        ];

        foreach ($guides as $guide) {
            $exists = DB::table('public_guides')->where('slug', $guide['slug'])->exists();

            if (! $exists) {
                DB::table('public_guides')->insert([
                    ...$guide,
                    'status' => 'published',
                    'published_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $faqs = [
            ['question' => 'Apakah pendaftaran akun sama dengan pendaftaran sertifikasi?', 'answer' => 'Tidak. Pendaftaran akun di /register/asesi hanya membuat akun Asesi. Setelah akun aktif, Anda memilih skema dan mengirim pendaftaran sertifikasi melalui menu Pendaftaran Saya.', 'category' => 'Akun', 'sort_order' => 10],
            ['question' => 'Mengapa akun saya belum bisa digunakan untuk login?', 'answer' => 'Akun baru dapat digunakan setelah email diverifikasi melalui tautan yang dikirim ke email terdaftar. Periksa juga folder spam atau buka halaman status registrasi.', 'category' => 'Akun', 'sort_order' => 20],
            ['question' => 'Bagaimana cara mengetahui skema yang dapat didaftarkan?', 'answer' => 'Buka menu Informasi Skema Sertifikasi. Hanya skema aktif, terpublikasi, dan masih berlaku yang ditampilkan pada portal publik.', 'category' => 'Pendaftaran', 'sort_order' => 30],
            ['question' => 'Di mana saya mengunggah dokumen persyaratan?', 'answer' => 'Dokumen persyaratan diunggah pada formulir APL-01 pendaftaran Anda. Daftar dokumen yang diminta ditampilkan pada halaman detail skema dan formulir APL-01.', 'category' => 'Formulir', 'sort_order' => 40],
            ['question' => 'Bagaimana cara melihat jadwal asesmen saya?', 'answer' => 'Setelah login, buka menu Jadwal Asesmen Saya. Jadwal yang telah dipublikasikan juga dapat dilihat publik melalui menu Jadwal Uji Kompetensi.', 'category' => 'Asesmen', 'sort_order' => 50],
            ['question' => 'Apakah QR Code pada sertifikat merupakan tanda tangan digital?', 'answer' => 'Bukan. QR Code adalah tautan menuju halaman verifikasi resmi. Keabsahan sertifikat tetap mengacu pada status yang tercatat di sistem LSP.', 'category' => 'Verifikasi', 'sort_order' => 60],
            ['question' => 'Mengapa sertifikat saya dinyatakan tidak valid?', 'answer' => 'Status sertifikat dapat berubah menjadi Kedaluwarsa, Ditangguhkan, atau Dicabut sesuai kebijakan LSP. Halaman verifikasi menampilkan status efektif terbaru.', 'category' => 'Verifikasi', 'sort_order' => 70],
            ['question' => 'Bagaimana cara menghubungi LSP KOMSINDO?', 'answer' => 'Alamat, nomor kontak, email, dan situs web resmi LSP tercantum pada footer setiap halaman portal publik.', 'category' => 'Umum', 'sort_order' => 80],
        ];

        foreach ($faqs as $faq) {
            if (! DB::table('public_faqs')->where('question', $faq['question'])->exists()) {
                DB::table('public_faqs')->insert([
                    ...$faq,
                    'status' => 'published',
                    'published_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('public_faqs')->whereIn('question', [
            'Apakah pendaftaran akun sama dengan pendaftaran sertifikasi?',
        ])->delete();
    }
};
