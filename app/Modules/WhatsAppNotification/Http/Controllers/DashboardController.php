<?php

namespace App\Modules\WhatsAppNotification\Http\Controllers;

use App\Modules\WhatsAppNotification\Enums\WhatsAppMessageStatus;
use App\Modules\WhatsAppNotification\Http\Controllers\Concerns\BuildsLogFilterOptions;
use App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog;
use App\Modules\WhatsAppNotification\Services\NotificationLogFilterService;
use App\Modules\WhatsAppNotification\Services\WhatsAppAccessService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    use BuildsLogFilterOptions;

    public function index(
        Request $request,
        WhatsAppAccessService $access,
        NotificationLogFilterService $filterService,
    ): View {
        Gate::authorize('viewAny', WhatsAppNotificationLog::class);

        $user = $request->user();
        $visible = $access->visibleLogs($user);
        $filters = $filterService->fromRequest($request);

        $statusCounts = $filterService
            ->apply(clone $visible, $filters, false)
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $stats = [
            'draft' => (int) ($statusCounts[WhatsAppMessageStatus::Draft->value] ?? 0),
            'prepared' => (int) ($statusCounts[WhatsAppMessageStatus::Prepared->value] ?? 0),
            'opened' => (int) ($statusCounts[WhatsAppMessageStatus::Opened->value] ?? 0),
            'confirmed_sent' => (int) ($statusCounts[WhatsAppMessageStatus::ConfirmedSent->value] ?? 0),
            'cancelled' => (int) ($statusCounts[WhatsAppMessageStatus::Cancelled->value] ?? 0),
            'total' => array_sum(array_map('intval', $statusCounts)),
        ];

        $logs = $filterService
            ->apply(clone $visible, $filters)
            ->with(['applicant', 'registration.scheme', 'registration.tuk', 'sender', 'assessor', 'template'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate((int) config('sim_serti.whatsapp.per_page', 20))
            ->withQueryString();

        return view('whatsapp.dashboard', [
            'filters' => $filters,
            'stats' => $stats,
            'logs' => $logs,
            ...$this->filterOptions($visible),
        ]);
    }
}
