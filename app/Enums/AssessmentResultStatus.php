<?php

namespace App\Enums;

/**
 * Status laporan hasil asesmen (Sprint 18).
 *
 * Status `reviewed` berarti laporan telah ditinjau secara administratif dan
 * bukan keputusan sertifikasi final. Keputusan final berada pada Sprint 19.
 */
enum AssessmentResultStatus: string
{
    case Draft = 'draft';
    case InProgress = 'in_progress';
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Returned = 'returned';
    case Resubmitted = 'resubmitted';
    case Reviewed = 'reviewed';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::InProgress => 'Sedang Disusun',
            self::Submitted => 'Telah Diajukan',
            self::UnderReview => 'Dalam Pemeriksaan',
            self::Returned => 'Dikembalikan untuk Perbaikan',
            self::Resubmitted => 'Diajukan Kembali',
            self::Reviewed => 'Telah Direview',
            self::Closed => 'Ditutup',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Draft => 'secondary',
            self::InProgress => 'info',
            self::Submitted => 'primary',
            self::UnderReview => 'info',
            self::Returned => 'warning',
            self::Resubmitted => 'primary',
            self::Reviewed => 'success',
            self::Closed => 'dark',
        };
    }

    /** Status yang masih boleh diubah oleh asesor penanggung jawab. */
    public function isAssessorEditable(): bool
    {
        return in_array($this, [self::Draft, self::InProgress, self::Returned], true);
    }

    public function isLocked(): bool
    {
        return in_array($this, [
            self::Submitted,
            self::UnderReview,
            self::Resubmitted,
            self::Reviewed,
            self::Closed,
        ], true);
    }

    /** Status yang menunggu tindakan reviewer administratif. */
    public function awaitsReview(): bool
    {
        return in_array($this, [self::Submitted, self::Resubmitted, self::UnderReview], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
