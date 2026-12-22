<?php

namespace App\Modules\Reports\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Pemformatan nilai tampilan laporan. Nilai mentah tetap disimpan terpisah
 * untuk ekspor XLSX/CSV sehingga tipe data tidak berubah menjadi teks tampilan.
 */
final class ReportFormatter
{
    public static function timezone(): string
    {
        return (string) config('sim_serti.reports.timezone', 'Asia/Jakarta');
    }

    public static function now(): Carbon
    {
        return Carbon::now(self::timezone());
    }

    public static function date(mixed $value): string
    {
        if (blank($value)) {
            return '-';
        }

        if ($value instanceof CarbonInterface) {
            return $value->copy()->timezone(self::timezone())->format('d-m-Y');
        }

        try {
            return Carbon::parse((string) $value, self::timezone())->format('d-m-Y');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    public static function datetime(mixed $value): string
    {
        if (blank($value)) {
            return '-';
        }

        if ($value instanceof CarbonInterface) {
            return $value->copy()->timezone(self::timezone())->format('d-m-Y H:i');
        }

        try {
            return Carbon::parse((string) $value, self::timezone())->format('d-m-Y H:i');
        } catch (\Throwable) {
            return (string) $value;
        }
    }

    public static function money(mixed $value): string
    {
        return 'Rp'.number_format((float) $value, 0, ',', '.');
    }

    public static function number(mixed $value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }

    /**
     * @return array<string, mixed>
     */
    public static function row(array $display, array $raw, array $tone = []): array
    {
        return [
            'display' => $display,
            'raw' => $raw,
            'tone' => $tone,
        ];
    }
}
