<?php

namespace App\Modules\Certificates\Services;

use App\Enums\CertificateNumberResetPolicy;
use App\Models\User;
use App\Modules\Certification\Models\Certificate;
use App\Modules\Certification\Models\CertificateNumberSequence;
use App\Modules\Certification\Models\CertificateSetting;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pembuat nomor sertifikat unik dengan penguncian advisory PostgreSQL per
 * cakupan (organisasi + skema + periode). Urutan disimpan per scope sehingga
 * kebijakan reset tahunan/bulanan/tidak pernah dapat diubah tanpa deploy.
 */
class CertificateNumberGenerator
{
    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * @return array{certificate_number: string, number: string, sequence: int, period: string, scope_key: string}
     */
    public function generate(
        CertificateSetting $settings,
        string $schemeCode,
        User $actor,
        Request $request,
    ): array {
        return DB::transaction(function () use ($settings, $schemeCode, $actor, $request): array {
            $now = now('Asia/Jakarta');
            $format = trim((string) $settings->number_format);
            $formatError = $this->formatError($format);

            if ($formatError !== null) {
                throw ValidationException::withMessages(['number_format' => $formatError]);
            }

            $policy = $settings->number_reset_policy;

            if (! $policy instanceof CertificateNumberResetPolicy) {
                $policy = CertificateNumberResetPolicy::tryFrom((string) $policy);
            }

            if (! $policy instanceof CertificateNumberResetPolicy) {
                throw ValidationException::withMessages([
                    'number_reset_policy' => 'Kebijakan reset penomoran tidak valid.',
                ]);
            }

            $orgCode = $this->sanitizeCode((string) $settings->organization_code);

            if ($orgCode === '') {
                throw ValidationException::withMessages([
                    'organization_code' => 'Kode organisasi wajib diisi untuk penomoran.',
                ]);
            }

            $scheme = $this->sanitizeCode($schemeCode) ?: 'SKEMA';
            $sequenceLength = (int) $settings->number_sequence_length;

            if ($sequenceLength < 3 || $sequenceLength > 12) {
                throw ValidationException::withMessages([
                    'number_sequence_length' => 'Panjang urutan nomor harus antara 3 sampai 12 digit.',
                ]);
            }

            $period = match ($policy) {
                CertificateNumberResetPolicy::Yearly => $now->format('Y'),
                CertificateNumberResetPolicy::Monthly => $now->format('Y-m'),
                CertificateNumberResetPolicy::Never => 'all',
            };

            $scopeKey = $orgCode.'|'.$scheme.'|'.$period;

            // Kunci advisory transaksi PostgreSQL menjamin dua penerbitan
            // bersamaan pada scope yang sama berjalan berurutan.
            DB::select(
                'SELECT pg_advisory_xact_lock(hashtext(?), hashtext(?)) AS locked',
                ['certificate_numbering', $scopeKey],
            );

            $sequence = CertificateNumberSequence::query()
                ->where('scope_key', $scopeKey)
                ->lockForUpdate()
                ->first();

            if (! $sequence) {
                $sequence = CertificateNumberSequence::create([
                    'scope_key' => $scopeKey,
                    'format' => $format,
                    'scheme_code' => $scheme,
                    'period' => $period,
                    'sequence' => 0,
                ]);
            }

            $next = (int) $sequence->sequence;
            $attempts = 0;

            do {
                $next++;
                $attempts++;

                if ($attempts > 100000) {
                    throw ValidationException::withMessages([
                        'certificate_number' => 'Tidak dapat menghasilkan nomor sertifikat unik.',
                    ]);
                }

                $candidate = str_replace(
                    ['{org}', '{scheme}', '{year}', '{month}', '{sequence}'],
                    [
                        $orgCode,
                        $scheme,
                        $now->format('Y'),
                        $now->format('m'),
                        str_pad((string) $next, $sequenceLength, '0', STR_PAD_LEFT),
                    ],
                    $format,
                );
            } while (Certificate::query()->where('certificate_number', $candidate)->exists());

            $sequence->forceFill([
                'format' => $format,
                'scheme_code' => $scheme,
                'period' => $period,
                'sequence' => $next,
                'last_generated_at' => $now,
            ])->save();

            $this->audit->record(
                $actor,
                'certificate.number_generated',
                $sequence,
                null,
                [
                    'certificate_number' => $candidate,
                    'scope_key' => $scopeKey,
                    'scheme_code' => $scheme,
                    'period' => $period,
                    'sequence' => $next,
                    'format' => $format,
                ],
                'Menghasilkan nomor sertifikat unik.',
                $request,
            );

            return [
                'certificate_number' => $candidate,
                'number' => $candidate,
                'sequence' => $next,
                'period' => $period,
                'scope_key' => $scopeKey,
            ];
        });
    }

    public function reset(User $actor, Request $request, CertificateSetting $setting): int
    {
        return DB::transaction(function () use ($actor, $request, $setting): int {
            $count = CertificateNumberSequence::query()->count();

            CertificateNumberSequence::query()->delete();

            $this->audit->record(
                $actor,
                'certificate.numbering.reset',
                $setting,
                ['sequences' => $count],
                ['sequences' => 0],
                'Mereset seluruh urutan penomoran sertifikat.',
                $request,
            );

            return $count;
        });
    }

    public function formatError(?string $format): ?string
    {
        $format = trim((string) $format);

        if ($format === '') {
            return 'Format nomor sertifikat wajib diisi.';
        }

        if (mb_strlen($format) > 150) {
            return 'Format nomor sertifikat maksimal 150 karakter.';
        }

        if (! str_contains($format, '{sequence}')) {
            return 'Format nomor sertifikat wajib memuat token {sequence}.';
        }

        $stripped = preg_replace('/\{(org|scheme|year|month|sequence)\}/', '', $format);

        if ($stripped === null || str_contains($stripped, '{') || str_contains($stripped, '}')) {
            return 'Format nomor hanya boleh memakai token {org}, {scheme}, {year}, {month}, dan {sequence}.';
        }

        return null;
    }

    private function sanitizeCode(string $value): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9_-]/', '', $value));
    }
}
