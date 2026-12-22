<?php

namespace App\Modules\Reports\Filters;

use App\Modules\Reports\Support\ReportFormatter;
use Carbon\CarbonImmutable;

/**
 * Filter laporan yang sudah tervalidasi dan dinormalisasi di server.
 *
 * Semua batas tanggal disimpan sebagai tanggal penuh pada zona waktu
 * Asia/Jakarta. Kueri tetap menerapkan batas awal/akhir hari saat memfilter
 * kolom timestamp.
 */
final class ReportFilter
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        public readonly string $reportType,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly ?string $dateFromInput,
        public readonly ?string $dateToInput,
        public readonly ?int $year,
        public readonly ?int $month,
        public readonly ?int $schemeId,
        public readonly ?int $mitraId,
        public readonly ?int $tukId,
        public readonly ?int $assessorId,
        public readonly ?string $status,
        public readonly ?string $reportTypeFilter,
        public readonly ?string $search,
        public readonly array $extra,
        public readonly string $sort,
        public readonly string $direction,
        public readonly int $perPage,
        public readonly int $page,
    ) {}

    public static function timezone(): string
    {
        return ReportFormatter::timezone();
    }

    public function fromDate(): string
    {
        return $this->from->toDateString();
    }

    public function toDate(): string
    {
        return $this->to->toDateString();
    }

    public function fromStart(): CarbonImmutable
    {
        return $this->from->startOfDay();
    }

    public function toEnd(): CarbonImmutable
    {
        return $this->to->endOfDay();
    }

    public function rangeDays(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    public function periodLabel(): string
    {
        return ReportFormatter::date($this->from).' s.d. '.ReportFormatter::date($this->to);
    }

    /**
     * Parameter filter untuk tautan, form ekspor, dan paginasi.
     *
     * @return array<string, mixed>
     */
    public function toQuery(): array
    {
        $query = [];

        if ($this->dateFromInput !== null) {
            $query['date_from'] = $this->dateFromInput;
        }
        if ($this->dateToInput !== null) {
            $query['date_to'] = $this->dateToInput;
        }
        if ($this->year !== null) {
            $query['year'] = $this->year;
        }
        if ($this->month !== null) {
            $query['month'] = $this->month;
        }
        if ($this->schemeId !== null) {
            $query['scheme_id'] = $this->schemeId;
        }
        if ($this->mitraId !== null) {
            $query['mitra_id'] = $this->mitraId;
        }
        if ($this->tukId !== null) {
            $query['tuk_id'] = $this->tukId;
        }
        if ($this->assessorId !== null) {
            $query['assessor_id'] = $this->assessorId;
        }
        if ($this->status !== null) {
            $query['status'] = $this->status;
        }
        if ($this->reportTypeFilter !== null) {
            $query['report_type'] = $this->reportTypeFilter;
        }
        if ($this->search !== null) {
            $query['search'] = $this->search;
        }
        foreach ($this->extra as $key => $value) {
            if ($value !== null && $value !== '') {
                $query[$key] = $value;
            }
        }
        if ($this->sort !== '') {
            $query['sort'] = $this->sort;
        }
        if ($this->direction !== '') {
            $query['direction'] = $this->direction;
        }

        return $query;
    }

    /**
     * Filter tanpa parameter tampilan (sort/page) untuk tautan ekspor.
     *
     * @return array<string, mixed>
     */
    public function exportQuery(): array
    {
        return array_diff_key($this->toQuery(), array_flip(['sort', 'direction']));
    }

    public function extraValue(string $key): ?string
    {
        $value = $this->extra[$key] ?? null;

        return $value === null || $value === '' ? null : (string) $value;
    }
}
