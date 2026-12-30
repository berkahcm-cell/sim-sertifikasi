<?php

namespace App\Modules\PhysicalCertificationAdministration\Support;

enum PackageType: string
{
    case AdministrasiKegiatan = 'administrasi_kegiatan';
    case LaporanHasilPelaksanaan = 'laporan_hasil_pelaksanaan_sertifikasi';

    public function label(): string
    {
        return match ($this) {
            self::AdministrasiKegiatan => 'Paket Administrasi Kegiatan',
            self::LaporanHasilPelaksanaan => 'Paket Laporan Hasil Pelaksanaan Sertifikasi',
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
        return [
            self::AdministrasiKegiatan->value => self::AdministrasiKegiatan->label(),
            self::LaporanHasilPelaksanaan->value => self::LaporanHasilPelaksanaan->label(),
        ];
    }

    /** @return list<array{type: DocumentType, required: bool}> */
    public function requiredDocuments(): array
    {
        return match ($this) {
            self::AdministrasiKegiatan => [
                ['type' => DocumentType::KeputusanPelaksanaan, 'required' => true],
                ['type' => DocumentType::DaftarHadirAsesi, 'required' => true],
                ['type' => DocumentType::DaftarHadirAsesor, 'required' => true],
                ['type' => DocumentType::DaftarHadirPenyelenggara, 'required' => false],
                ['type' => DocumentType::SuratTugasAsesor, 'required' => true],
                ['type' => DocumentType::SuratKeteranganTuk, 'required' => false],
                ['type' => DocumentType::BeritaAcaraPelaksanaan, 'required' => true],
                ['type' => DocumentType::DaftarKelengkapanAdministrasi, 'required' => true],
            ],
            self::LaporanHasilPelaksanaan => [
                ['type' => DocumentType::KeputusanPelaksanaan, 'required' => false],
                ['type' => DocumentType::BeritaAcaraPelaksanaan, 'required' => true],
                ['type' => DocumentType::BeritaAcaraVerifikasi, 'required' => false],
                ['type' => DocumentType::RekapHasilAsesmen, 'required' => true],
                ['type' => DocumentType::RekapKeputusanSertifikasi, 'required' => true],
                ['type' => DocumentType::DaftarKelengkapanAdministrasi, 'required' => true],
            ],
        };
    }
}
