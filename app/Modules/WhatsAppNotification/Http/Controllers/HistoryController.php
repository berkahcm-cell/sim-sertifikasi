<?php

namespace App\Modules\WhatsAppNotification\Http\Controllers;

use App\Models\User;
use App\Modules\UserManagement\Services\AuditLogService;
use App\Modules\WhatsAppNotification\Http\Controllers\Concerns\BuildsLogFilterOptions;
use App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog;
use App\Modules\WhatsAppNotification\Services\NotificationLogFilterService;
use App\Modules\WhatsAppNotification\Services\WhatsAppAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class HistoryController extends Controller
{
    use BuildsLogFilterOptions;

    public function index(
        Request $request,
        WhatsAppAccessService $access,
        NotificationLogFilterService $filterService,
    ): View {
        Gate::authorize('viewHistory', WhatsAppNotificationLog::class);

        $user = $request->user();
        $visible = $access->visibleLogs($user);
        $filters = $filterService->fromRequest($request);

        $logs = $filterService
            ->apply(clone $visible, $filters)
            ->with(['applicant', 'registration.scheme', 'registration.tuk', 'sender', 'assessor', 'template'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.whatsapp.per_page', 20))
            ->withQueryString();

        return view('whatsapp.history.index', [
            'filters' => $filters,
            'logs' => $logs,
            ...$this->filterOptions($visible),
        ]);
    }

    public function export(
        Request $request,
        WhatsAppAccessService $access,
        NotificationLogFilterService $filterService,
        AuditLogService $audit,
    ): StreamedResponse|RedirectResponse {
        Gate::authorize('exportHistory', WhatsAppNotificationLog::class);

        $user = $request->user();
        $visible = $access->visibleLogs($user);
        $filters = $filterService->fromRequest($request);

        $logs = $filterService
            ->apply(clone $visible, $filters)
            ->with(['applicant', 'registration.scheme', 'registration.tuk', 'sender', 'assessor', 'template'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(10000)
            ->get();

        $audit->recordEvent(
            $user,
            'whatsapp.history.export',
            'whatsapp_notification_log',
            null,
            null,
            [
                'filters' => array_filter($filters, static fn ($value): bool => $value !== '' && $value !== null),
                'row_count' => $logs->count(),
                'format' => 'csv',
            ],
            'Riwayat notifikasi WhatsApp diekspor ke CSV.',
            $request,
        );

        $filename = 'riwayat-notifikasi-whatsapp-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($logs): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'ID',
                'Dibuat',
                'Status',
                'Peran Pengirim',
                'Nama Pengirim',
                'Nomor Pengirim',
                'Asesor',
                'Nama Asesi',
                'Nomor Penerima',
                'Nomor Pendaftaran',
                'Skema',
                'TUK',
                'Template',
                'Pesan',
                'Disiapkan',
                'Dibuka WhatsApp',
                'Konfirmasi Manual',
                'Catatan Konfirmasi',
            ]);

            foreach ($logs as $log) {
                $row = [
                    $log->getKey(),
                    $log->created_at?->format('Y-m-d H:i:s'),
                    $log->status?->label() ?? '-',
                    $log->senderRoleLabel(),
                    $log->metadata['sender_name'] ?? $log->sender?->name ?? '-',
                    $log->sender_phone_snapshot ? '+'.$log->sender_phone_snapshot : '-',
                    $log->assessor?->displayName() ?? '-',
                    $log->applicant?->name ?? ($log->metadata['recipient_name'] ?? '-'),
                    $log->recipient_phone_snapshot ? '+'.$log->recipient_phone_snapshot : '-',
                    $log->registration?->registration_number ?? '-',
                    $log->registration?->scheme?->name ?? '-',
                    $log->registration?->tuk?->name ?? '-',
                    $log->template?->name ?? ($log->metadata['template_name'] ?? '-'),
                    $log->message_body,
                    $log->prepared_at?->format('Y-m-d H:i:s'),
                    $log->opened_at?->format('Y-m-d H:i:s'),
                    $log->confirmed_sent_at?->format('Y-m-d H:i:s'),
                    $log->confirmation_note,
                ];

                fputcsv($handle, array_map(fn ($value): string => $this->safeCsvCell($value), $row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function safeCsvCell(mixed $value): string
    {
        $text = $value === null ? '' : (string) $value;

        if ($text !== '' && preg_match('/^[=+\-@]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }
}
