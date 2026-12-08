<?php

namespace App\Services\Dashboard;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Validated dashboard date range expressed in the application timezone.
 *
 * The range is built from a small allow-list so a user cannot inject arbitrary
 * SQL dates. Custom ranges must contain two valid dates and the end date may
 * never be earlier than the start date.
 */
final class DateRange
{
    public const FILTERS = ['today', '7_days', '30_days', 'this_month', 'this_year', 'custom'];

    public const DEFAULT_FILTER = 'this_year';

    public function __construct(
        public readonly string $key,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly string $label,
        public readonly bool $isCustom = false,
    ) {}

    public static function fromRequest(Request $request): self
    {
        $validator = Validator::make($request->query(), [
            'filter' => ['nullable', Rule::in(self::FILTERS)],
            'start_date' => ['nullable', 'date_format:Y-m-d', 'required_if:filter,custom'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'required_if:filter,custom', 'after_or_equal:start_date'],
        ], [
            'filter.in' => 'Filter tanggal tidak dikenal.',
            'start_date.date_format' => 'Tanggal awal harus berformat dd-mm-yyyy pada data internal (YYYY-MM-DD).',
            'end_date.date_format' => 'Tanggal akhir harus berformat dd-mm-yyyy pada data internal (YYYY-MM-DD).',
            'start_date.required_if' => 'Tanggal awal wajib diisi untuk rentang khusus.',
            'end_date.required_if' => 'Tanggal akhir wajib diisi untuk rentang khusus.',
            'end_date.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ]);

        /** @var array{filter?: string|null, start_date?: string|null, end_date?: string|null} $data */
        $data = $validator->validate();

        $filter = $data['filter'] ?? self::DEFAULT_FILTER;
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');
        $now = CarbonImmutable::now($timezone);

        return match ($filter) {
            'today' => new self('today', $now->startOfDay(), $now->endOfDay(), 'Hari ini'),
            '7_days' => new self('7_days', $now->subDays(6)->startOfDay(), $now->endOfDay(), '7 hari terakhir'),
            '30_days' => new self('30_days', $now->subDays(29)->startOfDay(), $now->endOfDay(), '30 hari terakhir'),
            'this_month' => new self('this_month', $now->startOfMonth(), $now->endOfMonth()->endOfDay(), 'Bulan ini'),
            'this_year' => new self('this_year', $now->startOfYear(), $now->endOfYear()->endOfDay(), 'Tahun ini'),
            default => new self(
                'custom',
                CarbonImmutable::createFromFormat('Y-m-d', (string) $data['start_date'], $timezone)->startOfDay(),
                CarbonImmutable::createFromFormat('Y-m-d', (string) $data['end_date'], $timezone)->endOfDay(),
                'Rentang khusus',
                true,
            ),
        };
    }

    /**
     * Monthly buckets for chart labels, always including months without data.
     *
     * @return array<string, string> period (Y-m) => human label
     */
    public function months(): array
    {
        $cursor = $this->from->startOfMonth();
        $end = $this->to->startOfMonth();
        $months = [];

        while ($cursor->lessThanOrEqualTo($end)) {
            $months[$cursor->format('Y-m')] = $cursor->translatedFormat('M Y');
            $cursor = $cursor->addMonthNoOverflow();
        }

        return $months;
    }

    public function fromDate(): string
    {
        return $this->from->toDateString();
    }

    public function toDate(): string
    {
        return $this->to->toDateString();
    }

    /**
     * @return array{filter: string, start_date: string, end_date: string, label: string}
     */
    public function toArray(): array
    {
        return [
            'filter' => $this->key,
            'start_date' => $this->fromDate(),
            'end_date' => $this->toDate(),
            'label' => $this->label,
        ];
    }
}
