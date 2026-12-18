<?php

namespace App\Modules\Applicants\Services;

use App\Modules\ApplicantManagement\Models\Applicant;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Generator nomor asesi yang aman terhadap request bersamaan.
 *
 * PostgreSQL advisory lock per-prefix mencegah dua request memperoleh urutan
 * yang sama. Unique constraint pada applicants.applicant_number menjadi
 * pengaman terakhir. Nomor ini terpisah dari nomor pendaftaran dan sertifikat.
 */
class ApplicantNumberGenerator
{
    public function generate(): string
    {
        return DB::transaction(function (): string {
            $format = (string) config('sim_serti.applicant_number.format', 'ASE-{org}-{year}-{sequence}');

            if (! str_contains($format, '{sequence}')) {
                throw new InvalidArgumentException('Format nomor asesi wajib memuat token {sequence}.');
            }

            [$before, $after] = explode('{sequence}', $format, 2);

            if ($after !== '') {
                throw new InvalidArgumentException('Token {sequence} harus berada di akhir format nomor asesi.');
            }

            $prefix = $this->render($before);
            $this->acquireLock($prefix);

            $length = max((int) config('sim_serti.applicant_number.sequence_length', 6), 1);
            $sequence = $this->nextSequence($prefix);
            $candidate = $prefix.str_pad((string) $sequence, $length, '0', STR_PAD_LEFT);

            while (Applicant::withTrashed()->where('applicant_number', $candidate)->exists()) {
                $sequence++;
                $candidate = $prefix.str_pad((string) $sequence, $length, '0', STR_PAD_LEFT);
            }

            return $candidate;
        });
    }

    private function render(string $template): string
    {
        return strtr($template, [
            '{prefix}' => (string) config('sim_serti.applicant_number.prefix', 'ASE'),
            '{org}' => (string) config('sim_serti.applicant_number.organization_code', 'KMS'),
            '{year}' => now()->format('Y'),
            '{month}' => now()->format('m'),
            '{day}' => now()->format('d'),
        ]);
    }

    private function acquireLock(string $prefix): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::select('select pg_advisory_xact_lock(?)', [abs(crc32('applicant:'.$prefix))]);
    }

    private function nextSequence(string $prefix): int
    {
        $latest = Applicant::withTrashed()
            ->whereNotNull('applicant_number')
            ->where('applicant_number', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('applicant_number');

        if (! $latest) {
            return 1;
        }

        $suffix = substr((string) $latest, strlen($prefix));

        return ctype_digit($suffix) ? ((int) $suffix) + 1 : 1;
    }
}
