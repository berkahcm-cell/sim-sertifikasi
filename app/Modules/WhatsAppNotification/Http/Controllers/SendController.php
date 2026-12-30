<?php

namespace App\Modules\WhatsAppNotification\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Models\User;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\WhatsAppNotification\Models\WhatsAppMessageTemplate;
use App\Modules\WhatsAppNotification\Models\WhatsAppNotificationLog;
use App\Modules\WhatsAppNotification\Services\CertificationProgressService;
use App\Modules\WhatsAppNotification\Services\TemplatePlaceholderService;
use App\Modules\WhatsAppNotification\Services\WhatsAppAccessService;
use App\Modules\WhatsAppNotification\Services\WhatsAppNotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class SendController extends Controller
{
    public function index(Request $request, WhatsAppAccessService $access): View
    {
        $user = $request->user();
        $this->authorizeSender($user, $access);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(RegistrationStatus::values())],
            'scheme_id' => ['nullable', 'integer', 'exists:schemes,id'],
            'tuk_id' => ['nullable', 'integer', 'exists:tuks,id'],
        ]);

        $registrations = $access->sendableRegistrations($user)
            ->with([
                'applicant:id,name,phone,whatsapp',
                'scheme:id,name,code',
                'mitra:id,name',
                'tuk:id,name',
            ])
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['scheme_id'] ?? null, fn ($query, $id) => $query->where('scheme_id', $id))
            ->when($filters['tuk_id'] ?? null, fn ($query, $id) => $query->where('tuk_id', $id))
            ->orderByDesc('registered_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $batchId = trim((string) $request->query('batch', ''));
        $batchLogs = collect();

        if ($batchId !== '') {
            $batchLogs = $access->visibleLogs($user)
                ->where('sender_user_id', $user->getKey())
                ->where('metadata->batch_id', $batchId)
                ->with(['applicant', 'registration', 'template'])
                ->orderBy('id')
                ->get();
        }

        return view('whatsapp.send.index', [
            'filters' => $filters,
            'registrations' => $registrations,
            'templates' => WhatsAppMessageTemplate::query()->active()->orderBy('category')->orderBy('name')->get(),
            'statusOptions' => RegistrationStatus::options(),
            'schemeOptions' => Scheme::query()->orderBy('name')->pluck('name', 'id')->all(),
            'tukOptions' => Tuk::query()->orderBy('name')->pluck('name', 'id')->all(),
            'batchId' => $batchId,
            'batchLogs' => $batchLogs,
            'canSendAdmin' => $access->canSendAdmin($user),
            'canSendAssessor' => $access->canSendAssessor($user),
            'senderProfile' => $access->senderProfile($user),
        ]);
    }

    public function preview(
        Request $request,
        Registration $registration,
        WhatsAppAccessService $access,
        CertificationProgressService $progressService,
        TemplatePlaceholderService $placeholders,
    ): View {
        Gate::authorize('send', [WhatsAppNotificationLog::class, $registration]);

        $user = $request->user();
        $registration->loadMissing(['applicant', 'scheme', 'mitra', 'tuk']);
        $progress = $progressService->evaluate($registration);

        $templates = WhatsAppMessageTemplate::query()->active()->orderBy('category')->orderBy('name')->get();
        $selectedTemplate = $templates->firstWhere('id', (int) $request->query('template_id')) ?? $templates->first();

        $previewMessage = '';
        $placeholderError = null;

        if ($selectedTemplate) {
            try {
                $raw = (string) $selectedTemplate->body;
                $placeholders->assertValid($raw);
                $previewMessage = trim($placeholders->render(
                    $raw,
                    $progress['context'],
                    $selectedTemplate->placeholderKeys() ?: null,
                ));
            } catch (ValidationException $exception) {
                $placeholderError = collect($exception->errors())->flatten()->first();
                $previewMessage = (string) $selectedTemplate->body;
            }
        }

        return view('whatsapp.send.preview', [
            'registration' => $registration,
            'progress' => $progress,
            'sender' => $access->senderProfile($user),
            'recipient' => $access->recipientProfile($registration),
            'templates' => $templates,
            'selectedTemplate' => $selectedTemplate,
            'previewMessage' => $previewMessage,
            'placeholderError' => $placeholderError,
        ]);
    }

    public function store(
        Request $request,
        WhatsAppAccessService $access,
        WhatsAppNotificationService $notifications,
    ): RedirectResponse {
        $user = $request->user();
        $this->authorizeSender($user, $access);

        $maxRecipients = max(1, (int) config('sim_serti.whatsapp.max_bulk_recipients', 50));

        $data = $request->validate([
            'template_id' => ['required', 'integer', 'exists:whatsapp_message_templates,id'],
            'registration_id' => ['nullable', 'integer', 'exists:registrations,id'],
            'registration_ids' => ['nullable', 'array', 'max:'.$maxRecipients],
            'registration_ids.*' => ['integer', 'distinct', 'exists:registrations,id'],
            'message' => ['nullable', 'string', 'max:5000'],
            'save_draft' => ['nullable', 'boolean'],
        ]);

        $ids = array_values(array_unique(array_filter(array_map(
            'intval',
            array_merge(
                $data['registration_ids'] ?? [],
                isset($data['registration_id']) ? [$data['registration_id']] : [],
            ),
        ))));

        if ($ids === []) {
            throw ValidationException::withMessages([
                'registration_ids' => 'Pilih minimal satu pendaftaran penerima.',
            ]);
        }

        /** @var User $user */
        $template = WhatsAppMessageTemplate::query()->findOrFail((int) $data['template_id']);
        $messageOverride = isset($data['message']) && trim((string) $data['message']) !== '' ? (string) $data['message'] : null;
        $draft = $request->boolean('save_draft');

        if (count($ids) === 1) {
            $registration = Registration::query()->findOrFail($ids[0]);

            try {
                $log = $notifications->prepare($user, $registration, $template, $messageOverride, $draft);
            } catch (AuthorizationException $exception) {
                abort(403, $exception->getMessage());
            } catch (ValidationException $exception) {
                return back()->withInput()->withErrors($exception->errors());
            }

            return redirect()
                ->route('whatsapp.logs.show', $log)
                ->with('success', $draft
                    ? 'Draft notifikasi WhatsApp berhasil disimpan.'
                    : 'Notifikasi WhatsApp berhasil disiapkan. Periksa pesan sebelum membuka WhatsApp.');
        }

        $result = $notifications->prepareBatch($user, $ids, $template, $messageOverride, $draft);

        if ($result['logs'] === []) {
            return redirect()
                ->route('whatsapp.send.index')
                ->withInput()
                ->with('error', 'Tidak ada notifikasi yang dapat disiapkan. Periksa nomor pengirim/penerima dan kewenangan Anda.')
                ->with('batch_errors', $result['errors']);
        }

        $message = count($result['logs']).' notifikasi berhasil disiapkan sebagai proses terpisah per penerima.';

        if ($result['errors'] !== []) {
            $message .= ' '.count($result['errors']).' penerima dilewati.';
        }

        return redirect()
            ->route('whatsapp.send.index', ['batch' => $result['batch_id']])
            ->with('success', $message)
            ->with('batch_errors', $result['errors']);
    }

    private function authorizeSender(User $user, WhatsAppAccessService $access): void
    {
        if (! $user->can('whatsapp.view') || (! $access->canSendAdmin($user) && ! $access->canSendAssessor($user))) {
            abort(403, 'Anda tidak memiliki kewenangan menyiapkan notifikasi WhatsApp.');
        }
    }
}
