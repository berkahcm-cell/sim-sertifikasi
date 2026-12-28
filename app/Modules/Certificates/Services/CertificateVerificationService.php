<?php

namespace App\Modules\Certificates\Services;

use App\Enums\CertificateStatus;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateVerification;
use Illuminate\Http\Request;

/**
 * Verifikasi publik sertifikat berdasarkan token QR atau nomor sertifikat.
 *
 * Halaman publik hanya menerima ringkasan minimal: tanpa NIK, kontak, alamat,
 * maupun data internal. Kunjungan yang valid dicatat memakai hash kode, IP,
 * dan user-agent; token mentah tidak pernah disimpan di log verifikasi.
 */
class CertificateVerificationService
{
    public function __construct(private readonly CertificateSettingService $settings) {}

    /**
     * @return array<string, mixed>|null
     */
    public function verifyByToken(string $token, Request $request): ?array
    {
        $token = trim($token);

        if ($token === '' || preg_match('/^[A-Za-z0-9_-]{16,100}$/', $token) !== 1) {
            return null;
        }

        $certificate = Certificate::query()
            ->where('verification_token', $token)
            ->first();

        if (! $certificate) {
            return null;
        }

        return $this->present($certificate, $request, $token);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function verifyByNumber(string $number, Request $request): ?array
    {
        $number = trim($number);

        if ($number === '') {
            return null;
        }

        $certificate = Certificate::query()
            ->where('certificate_number', $number)
            ->first();

        if (! $certificate) {
            return null;
        }

        return $this->present($certificate, $request, null);
    }

    public function effectiveStatus(Certificate $certificate): CertificateStatus
    {
        $status = $certificate->status;

        if (in_array($status, [CertificateStatus::Issued, CertificateStatus::Active], true)
            && $certificate->valid_until !== null
            && $certificate->valid_until->toDateString() < now('Asia/Jakarta')->toDateString()) {
            return CertificateStatus::Expired;
        }

        return $status;
    }

    public function isValid(Certificate $certificate): bool
    {
        return in_array($this->effectiveStatus($certificate), [CertificateStatus::Issued, CertificateStatus::Active], true);
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Certificate $certificate, Request $request, ?string $rawToken): array
    {
        $certificate->loadMissing(['applicant', 'scheme']);

        $status = $this->effectiveStatus($certificate);
        $valid = in_array($status, [CertificateStatus::Issued, CertificateStatus::Active], true);
        $verifiedAt = now('Asia/Jakarta');
        $setting = $this->settings->current();
        $notice = trim((string) ($setting->verification_notice ?: config('sim_serti.certificate_verification_notice', 'Halaman verifikasi hanya menampilkan ringkasan status sertifikat.')));

        CertificateVerification::create([
            'certificate_id' => $certificate->getKey(),
            'verification_code' => hash('sha256', ($rawToken ?? $certificate->certificate_number).'|'.(string) config('app.key')),
            'result' => $status,
            'ip_hash' => hash('sha256', (string) $request->ip()),
            'user_agent_hash' => hash('sha256', (string) $request->userAgent()),
            'verified_at' => $verifiedAt,
        ]);

        return [
            'certificate_number' => $certificate->certificate_number,
            'holder_name' => $this->maskName((string) $certificate->applicant?->name),
            'scheme_name' => $certificate->scheme?->name,
            'scheme_code' => $certificate->scheme?->code,
            'issued_at' => $certificate->issued_at?->timezone('Asia/Jakarta')->format('Y-m-d'),
            'valid_from' => $certificate->valid_from?->format('Y-m-d'),
            'valid_until' => $certificate->valid_until?->format('Y-m-d'),
            'effective_status' => $status->value,
            'effective_status_label' => $status->label(),
            'issuer_name' => (string) ($setting->organization_name ?: config('sim_serti.organization', 'LSP Komsindo')),
            'is_valid' => $valid,
            'notice' => $notice,
            'verified_at' => $verifiedAt->toIso8601String(),
        ];
    }

    private function maskName(string $name): string
    {
        $parts = preg_split('/\s+/u', trim($name)) ?: [];
        $masked = [];

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }

            $masked[] = mb_strtoupper(mb_substr($part, 0, 1)).'***';
        }

        return $masked === [] ? '***' : implode(' ', $masked);
    }
}
