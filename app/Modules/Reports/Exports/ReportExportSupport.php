<?php

namespace App\Modules\Reports\Exports;

use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\Reports\Support\ReportCatalog;
use App\Modules\Reports\Support\ReportFormatter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Response;

/**
 * Helper bersama ekspor laporan: nama berkas, header respons privat,
 * metadata organisasi, logo lokal, dan sanitasi nilai sel.
 */
final class ReportExportSupport
{
    /**
     * @param  array<string, mixed>  $data
     */
    public static function filename(array $data, string $format): string
    {
        $catalog = $data['catalog'];
        $filter = $data['filter'];
        $slug = str_replace('/', '-', (string) ($catalog['slug'] ?? $catalog['key'] ?? 'laporan'));
        $generatedAt = self::generatedAt($data)->format('Ymd-His');

        return sprintf(
            'laporan-%s-%s-%s-%s.%s',
            $slug,
            $filter->fromDate(),
            $filter->toDate(),
            $generatedAt,
            $format,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function generatedAt(array $data): CarbonImmutable
    {
        $value = $data['generated_at'] ?? null;

        if ($value instanceof \DateTimeInterface) {
            return CarbonImmutable::instance($value)->timezone(ReportFormatter::timezone());
        }

        return CarbonImmutable::now(ReportFormatter::timezone());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function response(string $content, array $data, string $format, string $mime): Response
    {
        $filename = self::filename($data, $format);

        return response($content, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Length' => (string) strlen($content),
        ]);
    }

    /**
     * @return array{name: string, address: string, contact: string}
     */
    public static function organization(): array
    {
        $org = (array) config('sim_serti.reports', []);
        $identity = app(ApplicationSettingsService::class)->identity();

        return [
            'name' => (string) ($identity['lsp_name'] ?: ($org['organization_name'] ?? 'LSP Komsindo')),
            'address' => (string) ($identity['lsp_address'] ?: ($org['organization_address'] ?? '-')),
            'contact' => (string) ($identity['lsp_contact'] ?: ($org['organization_contact'] ?? '-')),
        ];
    }

    public static function internalLabel(): string
    {
        $label = config('sim_serti.reports.internal_label');

        return is_string($label) && trim($label) !== '' ? $label : ReportCatalog::INTERNAL_LABEL;
    }

    /**
     * Logo lokal opsional dalam bentuk data URI. Hanya PNG/JPEG/SVG lokal
     * yang dibaca; URL remote dan path di luar proyek ditolak.
     */
    public static function logoDataUri(): ?string
    {
        $appLogo = app(ApplicationSettingsService::class)->logoDataUri();

        if ($appLogo !== null) {
            return $appLogo;
        }

        $configured = config('sim_serti.reports.logo_path');

        if (! is_string($configured) || trim($configured) === '') {
            return null;
        }

        $path = trim($configured);
        $candidates = [];

        if (str_contains($path, '..')) {
            return null;
        }

        if (preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1 || str_starts_with($path, '/')) {
            $candidates[] = $path;
        } else {
            $candidates[] = base_path($path);
            $candidates[] = public_path($path);
            $candidates[] = storage_path('app/public/'.$path);
        }

        foreach ($candidates as $candidate) {
            if (! is_file($candidate) || ! is_readable($candidate)) {
                continue;
            }

            $extension = strtolower((string) pathinfo($candidate, PATHINFO_EXTENSION));
            $mime = match ($extension) {
                'png' => 'image/png',
                'jpg', 'jpeg' => 'image/jpeg',
                'svg' => 'image/svg+xml',
                default => null,
            };

            if ($mime === null) {
                continue;
            }

            $bytes = @file_get_contents($candidate);
            if ($bytes === false || $bytes === '') {
                continue;
            }

            if ($mime !== 'image/svg+xml') {
                $detected = @getimagesizefromstring($bytes);
                if ($detected === false || ($detected['mime'] ?? null) !== $mime) {
                    continue;
                }
            }

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        return null;
    }

    /**
     * Cegah formula injection CSV: string yang diawali karakter formula
     * diberi awalan apostrof. Nilai numerik asli tidak diubah.
     */
    public static function csvSafe(mixed $value): mixed
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        $string = (string) $value;

        if ($string === '') {
            return '';
        }

        if (preg_match('/^[=+\-@\t\r]/', $string) === 1 || preg_match('/^\s+[=+\-@]/', $string) === 1) {
            return "'".$string;
        }

        return $string;
    }

    /**
     * Bersihkan karakter kontrol yang ditolak writer XLSX.
     */
    public static function spreadsheetString(mixed $value): string
    {
        $string = (string) ($value ?? '');

        return (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $string);
    }
}
