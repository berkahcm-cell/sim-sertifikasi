<?php

namespace App\Modules\Certificates\Services;

use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateHistory;
use App\Modules\UserManagement\Services\AuditLogService;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Pembuat PDF sertifikat yang immutable.
 *
 * PDF selalu dirender dari snapshot yang dibekukan saat penerbitan. Setelah
 * `pdf_hash` terisi, berkas tidak pernah dibuat ulang: permintaan berikutnya
 * mengembalikan berkas tersimpan, dan jika berkas hilang sistem mengembalikan
 * 404 alih-alih menerbitkan dokumen berbeda dengan nomor yang sama.
 */
class CertificatePdfService
{
    public function __construct(
        private readonly CertificateSnapshotService $snapshots,
        private readonly CertificateQrService $qr,
        private readonly AuditLogService $audit,
    ) {}

    public function generate(Certificate $certificate, User $actor, Request $request): Certificate
    {
        return DB::transaction(function () use ($certificate, $actor, $request): Certificate {
            /** @var Certificate $locked */
            $locked = Certificate::query()
                ->whereKey($certificate->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $disk = Storage::disk('local');

            if (filled($locked->pdf_hash)) {
                if (blank($locked->file_path) || ! $disk->exists((string) $locked->file_path)) {
                    abort(404, 'Berkas PDF sertifikat tidak ditemukan.');
                }

                return $locked;
            }

            if (blank($locked->file_path) === false && $disk->exists((string) $locked->file_path)) {
                // Kolom file_path sudah terisi tetapi hash belum tercatat
                // (data lama). Jangan menimpa berkas; minta operator memeriksa.
                abort(409, 'Berkas sertifikat sudah ada tanpa hash; periksa integritas data.');
            }

            $hasSnapshot = is_array($locked->snapshot) && $locked->snapshot !== [];
            $snapshot = $hasSnapshot ? $locked->snapshot : $this->snapshots->build($locked);

            $qrChanged = false;
            if (blank($locked->qr_code_path) || ! $disk->exists((string) $locked->qr_code_path)) {
                $qrPath = $this->qr->store($locked, (string) ($locked->verification_url ?: $this->qr->verificationUrl($locked)));
                $locked->qr_code_path = $qrPath;
                $qrChanged = true;
            }

            $qrDataUri = $this->qr->dataUri($this->qr->storedOrGeneratedSvg($locked));
            $bytes = $this->render($snapshot, $qrDataUri);
            $hash = hash('sha256', $bytes);
            $path = sprintf('certificates/pdf/%d-%s.pdf', $locked->getKey(), substr($hash, 0, 12));

            $disk->put($path, $bytes);

            if (! $disk->exists($path) || hash('sha256', (string) $disk->get($path)) !== $hash) {
                throw new RuntimeException('Gagal menyimpan berkas PDF sertifikat secara utuh.');
            }

            $updates = [
                'file_path' => $path,
                'pdf_hash' => $hash,
                'pdf_generated_at' => now('Asia/Jakarta'),
                'template_version' => (string) ($snapshot['template']['version'] ?? '1.0'),
            ];

            if (! $hasSnapshot) {
                $updates['snapshot'] = $snapshot;
            }

            if ($qrChanged) {
                $updates['qr_code_path'] = $locked->qr_code_path;
            }

            $locked->forceFill($updates)->save();

            CertificateHistory::create([
                'certificate_id' => $locked->getKey(),
                'action' => 'pdf_generated',
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'reason' => 'PDF sertifikat dibentuk dari snapshot dan dikunci dengan hash SHA-256.',
                'actor_id' => $actor->getKey(),
                'metadata' => [
                    'file_path' => $path,
                    'pdf_hash' => $hash,
                    'template_version' => $updates['template_version'],
                ],
                'occurred_at' => now('Asia/Jakarta'),
            ]);

            $this->audit->record(
                $actor,
                'certificate.pdf_generated',
                $locked,
                null,
                [
                    'file_path' => $path,
                    'pdf_hash' => $hash,
                    'template_version' => $updates['template_version'],
                ],
                'Membentuk dan mengunci PDF sertifikat digital.',
                $request,
            );

            return $locked->refresh();
        });
    }

    /**
     * Pastikan snapshot tersedia untuk halaman cetak (termasuk sertifikat lama).
     */
    public function ensureSnapshot(Certificate $certificate, ?User $actor = null, ?Request $request = null): Certificate
    {
        if (is_array($certificate->snapshot) && $certificate->snapshot !== []) {
            return $certificate;
        }

        return DB::transaction(function () use ($certificate, $actor, $request): Certificate {
            /** @var Certificate $locked */
            $locked = Certificate::query()
                ->whereKey($certificate->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (is_array($locked->snapshot) && $locked->snapshot !== []) {
                return $locked;
            }

            $snapshot = $this->snapshots->build($locked);
            $locked->forceFill(['snapshot' => $snapshot])->save();

            CertificateHistory::create([
                'certificate_id' => $locked->getKey(),
                'action' => 'snapshot_created',
                'from_status' => $locked->status,
                'to_status' => $locked->status,
                'reason' => 'Snapshot dibuat untuk sertifikat yang diterbitkan sebelum Sprint 20.',
                'actor_id' => $actor?->getKey(),
                'metadata' => ['snapshot_version' => $snapshot['version'] ?? '1.0'],
                'occurred_at' => now('Asia/Jakarta'),
            ]);

            $this->audit->record(
                $actor,
                'certificate.snapshot_created',
                $locked,
                null,
                ['snapshot_version' => $snapshot['version'] ?? '1.0'],
                'Membekukan snapshot data sertifikat.',
                $request,
            );

            return $locked->refresh();
        });
    }

    /**
     * HTML dokumen sertifikat dari snapshot (tanpa data live yang dapat berubah).
     *
     * @param  array<string, mixed>  $snapshot
     */
    public function html(array $snapshot, string $qrDataUri): string
    {
        return view('certificates.pdf', [
            'snapshot' => $snapshot,
            'qrDataUri' => $qrDataUri,
        ])->render();
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function render(array $snapshot, string $qrDataUri): string
    {
        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->html($snapshot, $qrDataUri));
        $dompdf->setPaper(
            $this->paperSize($snapshot['template']['paper_size'] ?? null),
            $this->orientation($snapshot['template']['orientation'] ?? null),
        );
        $dompdf->render();

        $output = $dompdf->output();

        if ($output === '' || $output === null) {
            throw new RuntimeException('Dompdf tidak menghasilkan keluaran PDF.');
        }

        return $output;
    }

    private function paperSize(mixed $value): string
    {
        $normalized = strtolower(trim((string) $value));

        return match ($normalized) {
            'letter' => 'Letter',
            'legal' => 'Legal',
            default => 'A4',
        };
    }

    private function orientation(mixed $value): string
    {
        return strtolower(trim((string) $value)) === 'landscape' ? 'landscape' : 'portrait';
    }
}
