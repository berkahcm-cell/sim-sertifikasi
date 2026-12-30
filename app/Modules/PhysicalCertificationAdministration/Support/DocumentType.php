<?php

namespace App\Modules\PhysicalCertificationAdministration\Support;

enum DocumentType: string
{
    case KeputusanPelaksanaan = 'keputusan_pelaksanaan';
    case DaftarHadirAsesi = 'daftar_hadir_asesi';
    case DaftarHadirAsesor = 'daftar_hadir_asesor';
    case DaftarHadirPenyelenggara = 'daftar_hadir_penyelenggara';
    case SuratTugasAsesor = 'surat_tugas_asesor';
    case SuratKeteranganTuk = 'surat_keterangan_tuk';
    case BeritaAcaraPelaksanaan = 'berita_acara_pelaksanaan';
    case BeritaAcaraVerifikasi = 'berita_acara_verifikasi';
    case RekapHasilAsesmen = 'rekap_hasil_asesmen';
    case RekapKeputusanSertifikasi = 'rekap_keputusan_sertifikasi';
    case DaftarKelengkapanAdministrasi = 'daftar_kelengkapan_administrasi';

    public function label(): string
    {
        return match ($this) {
            self::KeputusanPelaksanaan => 'Keputusan Pelaksanaan Uji Kompetensi',
            self::DaftarHadirAsesi => 'Daftar Hadir Asesi',
            self::DaftarHadirAsesor => 'Daftar Hadir Asesor',
            self::DaftarHadirPenyelenggara => 'Daftar Hadir Penyelenggara',
            self::SuratTugasAsesor => 'Surat Tugas Asesor',
            self::SuratKeteranganTuk => 'Surat Keterangan Penggunaan Tempat Uji Kompetensi untuk Kegiatan Sertifikasi',
            self::BeritaAcaraPelaksanaan => 'Berita Acara Pelaksanaan Asesmen',
            self::BeritaAcaraVerifikasi => 'Berita Acara Verifikasi Hasil',
            self::RekapHasilAsesmen => 'Rekap Hasil Asesmen',
            self::RekapKeputusanSertifikasi => 'Rekap Keputusan Sertifikasi',
            self::DaftarKelengkapanAdministrasi => 'Daftar Kelengkapan Administrasi',
        };
    }

    public function shortLabel(): string
    {
        return match ($this) {
            self::SuratKeteranganTuk => 'Surat Keterangan TUK',
            default => $this->label(),
        };
    }

    public function numberType(): string
    {
        return $this->value;
    }

    public function numberPrefix(): string
    {
        return (string) config('sim_serti.physical_admin.numbering.prefixes.'.$this->value, 'DOK');
    }

    public function orientation(): string
    {
        return match ($this) {
            self::KeputusanPelaksanaan, self::BeritaAcaraPelaksanaan, self::RekapHasilAsesmen, self::RekapKeputusanSertifikasi, self::DaftarKelengkapanAdministrasi => 'landscape',
            default => 'portrait',
        };
    }

    public function menuSlug(): string
    {
        return match ($this) {
            self::KeputusanPelaksanaan => 'keputusan-pelaksanaan',
            self::DaftarHadirAsesi => 'daftar-hadir-asesi',
            self::DaftarHadirAsesor => 'daftar-hadir-asesor',
            self::DaftarHadirPenyelenggara => 'daftar-hadir-penyelenggara',
            self::SuratTugasAsesor => 'surat-tugas-asesor',
            self::SuratKeteranganTuk => 'surat-keterangan-tuk',
            self::BeritaAcaraPelaksanaan => 'berita-acara-pelaksanaan',
            self::BeritaAcaraVerifikasi => 'berita-acara-verifikasi',
            self::RekapHasilAsesmen => 'rekap-hasil-asesmen',
            self::RekapKeputusanSertifikasi => 'rekap-keputusan-sertifikasi',
            self::DaftarKelengkapanAdministrasi => 'daftar-kelengkapan-administrasi',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
