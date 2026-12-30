<?php

namespace App\Modules\WhatsAppNotification\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog;
use App\Modules\WhatsAppNotification\Services\CertificationProgressService;
use App\Modules\WhatsAppNotification\Services\WhatsAppAccessService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class ProgressController extends Controller
{
    public function index(
        Request $request,
        WhatsAppAccessService $access,
        CertificationProgressService $progressService,
    ): View {
        Gate::authorize('viewAny', WhatsAppNotificationLog::class);

        $user = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(RegistrationStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
        ]);

        $registrations = $access->sendableRegistrations($user)
            ->with(['applicant', 'scheme', 'mitra', 'tuk'])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['scheme_id'] ?? null, fn ($query, $id) => $query->where('scheme_id', $id))
            ->when($filters['tuk_id'] ?? null, fn ($query, $id) => $query->where('tuk_id', $id))
            ->orderByDesc('registered_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $progressMap = [];

        foreach ($registrations->items() as $registration) {
            $progressMap[$registration->getKey()] = $progressService->evaluate($registration);
        }

        return view('whatsapp.progress.index', [
            'filters' => $filters,
            'registrations' => $registrations,
            'progressMap' => $progressMap,
            'statusOptions' => RegistrationStatus::options(),
            'schemeOptions' => Scheme::query()->orderBy('name')->pluck('name', 'id')->all(),
            'tukOptions' => Tuk::query()->orderBy('name')->pluck('name', 'id')->all(),
        ]);
    }

    public function show(
        Request $request,
        Registration $registration,
        WhatsAppAccessService $access,
        CertificationProgressService $progressService,
    ): View {
        Gate::authorize('viewProgress', [WhatsAppNotificationLog::class, $registration]);

        $registration->loadMissing(['applicant', 'scheme', 'mitra', 'tuk']);
        $progress = $progressService->evaluate($registration);

        return view('whatsapp.progress.show', [
            'registration' => $registration,
            'progress' => $progress,
            'canSend' => $access->canSendTo($request->user(), $registration),
        ]);
    }
}
