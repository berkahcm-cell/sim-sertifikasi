<?php

namespace App\Modules\WhatsAppNotification\Services;

use App\Modules\WhatsAppNotification\Enums\WhatsAppMessageStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Filter riwayat/dashboard notifikasi: tanggal, pengirim, Asesi, skema, TUK,
 * status, dan pencarian teks.
 */
class NotificationLogFilterService
{
    /**
     * @return array{
     *     date_from: string|null,
     *     date_to: string|null,
     *     sender_user_id: string,
     *     applicant_id: string,
     *     scheme_id: string,
     *     tuk_id: string,
     *     status: string,
     *     search: string
     * }
     */
    public function fromRequest(Request $request): array
    {
        return [
            'date_from' => $this->dateOrNull($request->query('date_from')),
            'date_to' => $this->dateOrNull($request->query('date_to')),
            'sender_user_id' => $this->digitsOrEmpty($request->query('sender_user_id')),
            'applicant_id' => $this->digitsOrEmpty($request->query('applicant_id')),
            'scheme_id' => $this->digitsOrEmpty($request->query('scheme_id')),
            'tuk_id' => $this->digitsOrEmpty($request->query('tuk_id')),
            'status' => $this->statusOrEmpty($request->query('status')),
            'search' => trim((string) $request->query('search', '')),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function apply(Builder $query, array $filters, bool $applyStatus = true): Builder
    {
        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (! empty($filters['sender_user_id'])) {
            $query->where('sender_user_id', (int) $filters['sender_user_id']);
        }

        if (! empty($filters['applicant_id'])) {
            $query->where('applicant_id', (int) $filters['applicant_id']);
        }

        if (! empty($filters['scheme_id'])) {
            $schemeId = (int) $filters['scheme_id'];
            $query->whereHas('registration', fn (Builder $registration) => $registration->where('scheme_id', $schemeId));
        }

        if (! empty($filters['tuk_id'])) {
            $tukId = (int) $filters['tuk_id'];
            $query->whereHas('registration', fn (Builder $registration) => $registration->where('tuk_id', $tukId));
        }

        if ($applyStatus && ! empty($filters['status']) && WhatsAppMessageStatus::tryFrom((string) $filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['search'])) {
            $query->search((string) $filters['search']);
        }

        return $query;
    }

    public function dateOrNull(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : '';

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    private function digitsOrEmpty(mixed $value): string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return ctype_digit($value) ? $value : '';
    }

    private function statusOrEmpty(mixed $value): string
    {
        $value = is_scalar($value) ? trim((string) $value) : '';

        return WhatsAppMessageStatus::tryFrom($value) ? $value : '';
    }
}
