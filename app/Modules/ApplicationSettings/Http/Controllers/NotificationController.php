<?php

namespace App\Modules\ApplicationSettings\Http\Controllers;

use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(private readonly ApplicationSettingsService $settings) {}

    public function edit(): View
    {
        Gate::authorize('settings.view');

        return view('application-settings.notification', [
            'notification' => $this->settings->notification(),
            'mailer' => (string) config('mail.default', 'log'),
            'host' => (string) config('mail.mailers.smtp.host', ''),
            'port' => (string) config('mail.mailers.smtp.port', ''),
            'encryption' => (string) config('mail.mailers.smtp.encryption', ''),
            'usernameConfigured' => filled(config('mail.mailers.smtp.username')),
            'queueConnection' => (string) config('queue.default', 'sync'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.update');

        $data = $request->validate([
            'email_enabled' => ['nullable', 'boolean'],
            'database_enabled' => ['nullable', 'boolean'],
            'mail_from_name' => ['required', 'string', 'max:100'],
            'mail_from_address' => ['required', 'email', 'max:150'],
            'subject_prefix' => ['required', 'string', 'max:80'],
            'email_footer' => ['required', 'string', 'max:500'],
        ]);

        $data['email_enabled'] = $request->boolean('email_enabled');
        $data['database_enabled'] = $request->boolean('database_enabled');

        /** @var User $actor */
        $actor = $request->user();
        $this->settings->updateNotification($data, $actor, $request);

        return redirect()->route('admin.application-settings.notification.edit')
            ->with('success', 'Pengaturan notifikasi dan email berhasil disimpan.');
    }
}
