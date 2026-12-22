<?php

namespace App\Modules\Reports\Support;

/**
 * Daftar permission Sprint 22. Permission warisan `reports.view` dan
 * `reports.export` tetap dipertahankan di katalog untuk kompatibilitas.
 */
final class ReportPermissions
{
    public const DASHBOARD_VIEW = 'reports.dashboard.view';

    /** @var list<string> */
    public const EXPORT_FORMATS = ['pdf', 'xlsx', 'csv'];

    /** @var list<string> */
    public const ALL = [
        self::DASHBOARD_VIEW,
        'reports.applicants.view',
        'reports.registrations.view',
        'reports.apl01.view',
        'reports.apl02.view',
        'reports.mitra.view',
        'reports.tuk.view',
        'reports.assessors.view',
        'reports.assessments.view',
        'reports.decisions.view',
        'reports.certificates.view',
        'reports.finance.view',
        'reports.export.pdf',
        'reports.export.xlsx',
        'reports.export.csv',
    ];

    public static function exportPermission(string $format): ?string
    {
        return in_array($format, self::EXPORT_FORMATS, true) ? 'reports.export.'.$format : null;
    }

    public static function formatLabel(string $format): string
    {
        return match ($format) {
            'pdf' => 'PDF',
            'xlsx' => 'Excel (XLSX)',
            'csv' => 'CSV',
            default => strtoupper($format),
        };
    }
}
