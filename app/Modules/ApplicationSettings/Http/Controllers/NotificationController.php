<?php

namespace App\Modules\ApplicationSettings\Http\Controllers;

use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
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
            'passwordConfigured' => $this->settings->notification()['password_configured'],
            'queueConnection' => (string) config('queue.default', 'sync'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.update');

        $data = $request->validate([
            'email_enabled' => ['nullable', 'boolean'],
            'database_enabled' => ['nullable', 'boolean'],
            'mailer' => ['nullable', 'string', Rule::in(['log', 'smtp', 'array'])],
            'host' => ['nullable', 'required_if:mailer,smtp', 'string', 'max:255'],
            'port' => ['nullable', 'required_if:mailer,smtp', 'integer', 'between:1,65535'],
            'encryption' => ['nullable', 'string', Rule::in(['', 'tls', 'ssl', 'starttls'])],
            'username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:500'],
            'clear_mail_password' => ['nullable', 'boolean'],
            'mail_from_name' => ['required', 'string', 'max:100'],
            'mail_from_address' => ['required', 'email', 'max:150'],
            'subject_prefix' => ['required', 'string', 'max:80'],
            'email_footer' => ['required', 'string', 'max:500'],
            'registration_verification_hours' => ['nullable', 'integer', 'between:1,720'],
            'registration_email_subject' => ['nullable', 'string', 'max:150'],
            'registration_email_intro' => ['nullable', 'string', 'max:2000'],
            'assessor_registration_email_subject' => ['nullable', 'string', 'max:150'],
            'assessor_registration_email_intro' => ['nullable', 'string', 'max:2000'],
        ]);

        $data['email_enabled'] = $request->boolean('email_enabled');
        $data['database_enabled'] = $request->boolean('database_enabled');
        $data['clear_mail_password'] = $request->boolean('clear_mail_password');

        $current = $this->settings->notification();
        $defaults = [
            'mailer' => $current['mailer'],
            'host' => $current['host'],
            'port' => $current['port'],
            'encryption' => $current['encryption'],
            'username' => $current['username'],
            'mail_password' => '',
            'registration_verification_hours' => $current['registration_verification_hours'],
            'registration_email_subject' => $current['registration_email_subject'],
            'registration_email_intro' => $current['registration_email_intro'],
            'assessor_registration_email_subject' => $current['assessor_registration_email_subject'],
            'assessor_registration_email_intro' => $current['assessor_registration_email_intro'],
        ];

        foreach ($defaults as $key => $value) {
            if (! array_key_exists($key, $data) || $data[$key] === null) {
                $data[$key] = $value;
            }
        }

        /** @var User $actor */
        $actor = $request->user();
        $this->settings->updateNotification($data, $actor, $request);

        return redirect()->route('admin.application-settings.notification.edit')
            ->with('success', 'Pengaturan notifikasi dan email berhasil disimpan.');
    }
}
