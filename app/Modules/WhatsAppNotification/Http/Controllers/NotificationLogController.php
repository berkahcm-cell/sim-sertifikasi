<?php

namespace App\Modules\WhatsAppNotification\Http\Controllers;

use App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog;
use App\Modules\WhatsAppNotification\Services\WhatsAppNotificationService;
use App\Modules\WhatsAppNotification\Services\WhatsAppUrlBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class NotificationLogController extends Controller
{
    public function show(
        Request $request,
        WhatsAppNotificationLog $log,
        WhatsAppUrlBuilder $urls,
    ): View {
        Gate::authorize('view', $log);

        $log->loadMissing(['applicant', 'registration.scheme', 'registration.tuk', 'sender', 'assessor', 'template']);

        return view('whatsapp.logs.show', [
            'log' => $log,
            'whatsappUrl' => $urls->buildOrNull($log->recipient_phone_snapshot, $log->message_body),
            'canOperate' => Gate::allows('operate', $log),
            'canEditMessage' => Gate::allows('operate', $log) && $log->status?->isEditable(),
            'canOpen' => Gate::allows('operate', $log) && $log->status?->isOpenable(),
            'canConfirm' => Gate::allows('operate', $log) && $log->status?->isConfirmable(),
            'canCancel' => Gate::allows('operate', $log) && $log->status?->isCancellable(),
        ]);
    }

    public function update(
        Request $request,
        WhatsAppNotificationLog $log,
        WhatsAppNotificationService $notifications,
    ): RedirectResponse {
        Gate::authorize('operate', $log);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ]);

        $notifications->updateMessage($request->user(), $log, $data['message']);

        return redirect()
            ->route('whatsapp.logs.show', $log)
            ->with('success', 'Pesan notifikasi berhasil diperbarui.');
    }

    public function open(
        Request $request,
        WhatsAppNotificationLog $log,
        WhatsAppNotificationService $notifications,
    ): RedirectResponse {
        Gate::authorize('operate', $log);

        $data = $request->validate([
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        try {
            $result = $notifications->open($request->user(), $log, $data['message'] ?? null);
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        return redirect()->away($result['url']);
    }

    public function confirm(
        Request $request,
        WhatsAppNotificationLog $log,
        WhatsAppNotificationService $notifications,
    ): RedirectResponse {
        Gate::authorize('operate', $log);

        $data = $request->validate([
            'confirmed' => ['accepted'],
            'confirmation_note' => ['nullable', 'string', 'max:1000'],
        ], [
            'confirmed.accepted' => 'Centang pernyataan konfirmasi manual bahwa pesan telah dikirim.',
        ]);

        try {
            $notifications->confirm(
                $request->user(),
                $log,
                $request->boolean('confirmed'),
                $data['confirmation_note'] ?? null,
            );
        } catch (ValidationException $exception) {
            return back()->withInput()->withErrors($exception->errors());
        }

        return redirect()
            ->route('whatsapp.logs.show', $log)
            ->with('success', 'Status terkirim dikonfirmasi secara manual oleh pengirim.');
    }

    public function cancel(
        Request $request,
        WhatsAppNotificationLog $log,
        WhatsAppNotificationService $notifications,
    ): RedirectResponse {
        Gate::authorize('operate', $log);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $notifications->cancel($request->user(), $log, $data['reason'] ?? null);

        return redirect()
            ->route('whatsapp.logs.show', $log)
            ->with('success', 'Notifikasi WhatsApp dibatalkan.');
    }
}
