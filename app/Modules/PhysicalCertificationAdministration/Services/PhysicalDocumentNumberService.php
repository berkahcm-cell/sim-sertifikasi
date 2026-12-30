<?php

namespace App\Modules\PhysicalCertificationAdministration\Services;

use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentNumberSequence;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackage;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penomoran dokumen fisik: transaksi + advisory lock PostgreSQL per jenis
 * dan periode, unique index, nomor batal tidak pernah dipakai ulang.
 */
final class PhysicalDocumentNumberService
{
    /** @var array<string, string> */
    public const TYPES = [
        'keputusan_pelaksanaan' => 'Keputusan Pelaksanaan Uji Kompetensi',
        'daftar_hadir_asesi' => 'Daftar Hadir Asesi',
        'daftar_hadir_asesor' => 'Daftar Hadir Asesor',
        'daftar_hadir_penyelenggara' => 'Daftar Hadir Penyelenggara',
        'surat_tugas_asesor' => 'Surat Tugas Asesor',
        'surat_keterangan_tuk' => 'Surat Keterangan Penggunaan TUK',
        'berita_acara_pelaksanaan' => 'Berita Acara Pelaksanaan Asesmen',
        'berita_acara_verifikasi' => 'Berita Acara Verifikasi Hasil',
        'rekap_hasil_asesmen' => 'Rekap Hasil Asesmen',
        'rekap_keputusan_sertifikasi' => 'Rekap Keputusan Sertifikasi',
        'daftar_kelengkapan_administrasi' => 'Daftar Kelengkapan Administrasi',
        'laporan_kegiatan' => 'Laporan Kegiatan',
        'paket_laporan' => 'Paket Laporan Fisik',
    ];

    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicationSettingsService $settings,
    ) {}

    public function generate(string $documentType, User $actor, ?string $period = null, ?Request $request = null): string
    {
        if (! array_key_exists($documentType, self::TYPES)) {
            throw ValidationException::withMessages(['document_type' => 'Jenis nomor dokumen tidak dikenal.']);
        }

        $period ??= now(config('sim_serti.physical_admin.timezone', 'Asia/Jakarta'))->format('Y');
        $maxRetries = max(1, (int) config('sim_serti.physical_admin.numbering.max_retries', 5));
        $appNumbering = $this->settings->numbering();

        for ($attempt = 0; $attempt < $maxRetries; $attempt++) {
            try {
                return DB::transaction(function () use ($documentType, $period, $actor, $appNumbering): string {
                    $key = 'physical_admin_number:'.$documentType.':'.$period;

                    if (DB::connection()->getDriverName() === 'pgsql') {
                        DB::selectOne('SELECT pg_advisory_xact_lock(hashtext(?)) AS locked', [$key]);
                    }

                    $row = PhysicalDocumentNumberSequence::query()
                        ->where('document_type', $documentType)
                        ->where('period', $period)
                        ->lockForUpdate()
                        ->first();

                    if ($row === null) {
                        $row = PhysicalDocumentNumberSequence::create([
                            'document_type' => $documentType,
                            'period' => $period,
                            'prefix' => $this->defaultPrefix($documentType),
                            'format' => $this->defaultFormat($appNumbering),
                            'sequence' => 0,
                            'sequence_length' => $this->defaultSequenceLength($appNumbering),
                            'organization_code' => $this->defaultOrganizationCode($appNumbering),
                            'updated_by' => $actor->getKey(),
                        ]);
                        $row = PhysicalDocumentNumberSequence::query()->whereKey($row->getKey())->lockForUpdate()->firstOrFail();
                    }

                    $row->sequence = (int) $row->sequence + 1;
                    $row->last_generated_at = now();
                    $row->save();

                    $number = $this->format($row);
                    $guard = 0;

                    while ($this->numberExists($number) && $guard < 1000) {
                        $row->sequence = (int) $row->sequence + 1;
                        $row->save();
                        $number = $this->format($row);
                        $guard++;
                    }

                    if ($this->numberExists($number)) {
                        throw new \RuntimeException('Gagal menemukan nomor dokumen unik.');
                    }

                    return $number;
                });
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === $maxRetries - 1) {
                    throw $exception;
                }
                usleep(20000 * ($attempt + 1));
            }
        }

        throw new \RuntimeException('Gagal membuat nomor dokumen unik.');
    }

    /**
     * @param  array{prefix: string, format: string, sequence: int, sequence_length: int, organization_code: string}  $data
     */
    public function configure(string $documentType, string $period, array $data, User $actor, ?Request $request = null): PhysicalDocumentNumberSequence
    {
        if (! array_key_exists($documentType, self::TYPES)) {
            throw ValidationException::withMessages(['document_type' => 'Jenis nomor dokumen tidak dikenal.']);
        }

        if (! preg_match('/^\d{4}$/', $period)) {
            throw ValidationException::withMessages(['period' => 'Periode tahun harus 4 digit.']);
        }

        if (! preg_match('/^[A-Za-z0-9_\-\/\.]{1,30}$/', (string) $data['prefix'])) {
            throw ValidationException::withMessages(['prefix' => 'Prefix hanya huruf, angka, garis miring, titik, atau tanda hubung.']);
        }

        $allowedTokens = ['{prefix}', '{org}', '{year}', '{period}', '{sequence}'];
        $stripped = str_replace($allowedTokens, '', (string) $data['format']);
        if (preg_match('/[{}]/', $stripped) || ! str_contains((string) $data['format'], '{sequence}')) {
            throw ValidationException::withMessages(['format' => 'Format wajib memakai token {sequence} dan hanya token yang didukung.']);
        }

        return DB::transaction(function () use ($documentType, $period, $data, $actor, $request): PhysicalDocumentNumberSequence {
            $key = 'physical_admin_number_config:'.$documentType.':'.$period;

            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::selectOne('SELECT pg_advisory_xact_lock(hashtext(?)) AS locked', [$key]);
            }

            $sequence = PhysicalDocumentNumberSequence::query()
                ->where('document_type', $documentType)
                ->where('period', $period)
                ->lockForUpdate()
                ->first();
            $old = $sequence?->only(['prefix', 'format', 'sequence', 'sequence_length', 'organization_code']);

            if ($sequence === null) {
                $sequence = new PhysicalDocumentNumberSequence([
                    'document_type' => $documentType,
                    'period' => $period,
                ]);
            }

            $sequence->fill([
                'prefix' => $data['prefix'],
                'format' => $data['format'],
                'sequence' => max(0, (int) $data['sequence']),
                'sequence_length' => max(1, min(10, (int) $data['sequence_length'])),
                'organization_code' => $data['organization_code'],
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit->record($actor, 'physical_admin.numbering_updated', $sequence, $old, $sequence->only(['prefix', 'format', 'sequence', 'sequence_length', 'organization_code']), 'Memperbarui penomoran dokumen fisik.', $request);

            return $sequence->refresh();
        });
    }

    public function format(PhysicalDocumentNumberSequence $row): string
    {
        $padded = str_pad((string) $row->sequence, max(1, (int) $row->sequence_length), '0', STR_PAD_LEFT);

        return str_replace(
            ['{prefix}', '{org}', '{year}', '{period}', '{sequence}'],
            [(string) $row->prefix, (string) $row->organization_code, (string) $row->period, (string) $row->period, $padded],
            (string) $row->format,
        );
    }

    public function defaultPrefix(string $documentType): string
    {
        return (string) config('sim_serti.physical_admin.numbering.prefixes.'.$documentType, 'DOK');
    }

    private function numberExists(string $number): bool
    {
        return PhysicalDocumentRecord::query()->where('document_number', $number)->exists()
            || PhysicalReportPackage::query()->where('package_number', $number)->exists();
    }

    /** @return array<string, array<string, mixed>> */
    public function defaults(): array
    {
        $appNumbering = $this->settings->numbering();
        $defaults = [];

        foreach (self::TYPES as $type => $label) {
            $defaults[$type] = [
                'label' => $label,
                'prefix' => $this->defaultPrefix($type),
                'format' => $this->defaultFormat($appNumbering),
                'sequence_length' => $this->defaultSequenceLength($appNumbering),
                'organization_code' => $this->defaultOrganizationCode($appNumbering),
            ];
        }

        return $defaults;
    }

    /**
     * Format/ organisasi/ panjang urutan mengikuti pengaturan penomoran aplikasi
     * (Application Settings) agar konsisten dengan modul administrasi lain.
     *
     * @param  array<string, mixed>  $appNumbering
     */
    private function defaultFormat(array $appNumbering): string
    {
        $format = trim((string) ($appNumbering['assessment_admin_number_format'] ?? ''));
        if ($format === '' || ! str_contains($format, '{sequence}')) {
            $format = (string) config('sim_serti.physical_admin.numbering.format', '{prefix}/{org}/{year}/{sequence}');
        }

        return $format;
    }

    /** @param array<string, mixed> $appNumbering */
    private function defaultSequenceLength(array $appNumbering): int
    {
        $length = (int) ($appNumbering['assessment_admin_sequence_length'] ?? 0);
        if ($length < 1) {
            $length = (int) config('sim_serti.physical_admin.numbering.sequence_length', 5);
        }

        return max(1, min(10, $length));
    }

    /** @param array<string, mixed> $appNumbering */
    private function defaultOrganizationCode(array $appNumbering): string
    {
        $code = trim((string) ($appNumbering['assessment_admin_organization_code'] ?? ''));
        if ($code === '') {
            $code = (string) config('sim_serti.physical_admin.numbering.organization_code', 'KOM');
        }

        return $code;
    }
}
