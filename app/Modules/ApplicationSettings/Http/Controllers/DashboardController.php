<?php

namespace App\Modules\ApplicationSettings\Http\Controllers;

use App\Models\SystemSetting;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\Certification\Models\CertificateSetting;
use App\Modules\Payments\Models\PaymentSetting;
use App\Modules\Payments\Services\PaymentGatewayService;
use App\Modules\Payments\Services\PaymentSettingService;
use Illuminate\Routing\Controller;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(
        ApplicationSettingsService $settings,
        PaymentSettingService $paymentSettings,
        PaymentGatewayService $gateway,
    ): View {
        $identity = $settings->identity();
        $notification = $settings->notification();
        $assessment = $settings->assessment();

        return view('application-settings.dashboard', [
            'identity' => $identity,
            'numbering' => $settings->numbering(),
            'assessment' => $assessment,
            'notification' => $notification,
            'certificateSetting' => CertificateSetting::query()->orderBy('id')->first(),
            'paymentSetting' => PaymentSetting::query()->orderBy('id')->first() ?? $paymentSettings->current(),
            'gatewayConfigured' => $gateway->isConfigured(),
            'updatedSettings' => SystemSetting::query()->orderByDesc('updated_at')->limit(8)->get(),
            'sections' => [
                ['key' => 'identity', 'label' => 'Identitas Aplikasi & LSP', 'icon' => 'bi-building', 'route' => 'admin.application-settings.identity.edit', 'summary' => $identity['app_name'].' · '.$identity['lsp_name']],
                ['key' => 'numbering', 'label' => 'Penomoran Dokumen', 'icon' => 'bi-123', 'route' => 'admin.application-settings.numbering.edit', 'summary' => 'Registrasi '.$settings->numbering()['registration_number_prefix'].' · Invoice '.$settings->numbering()['invoice_number_prefix']],
                ['key' => 'assessment', 'label' => 'Template Administrasi Asesmen', 'icon' => 'bi-layout-text-window-reverse', 'route' => 'admin.application-settings.assessment.edit', 'summary' => $assessment['internal_label']],
                ['key' => 'certificate', 'label' => 'Sertifikat', 'icon' => 'bi-award', 'route' => 'admin.application-settings.certificate.edit', 'summary' => $identity['lsp_code'].' · masa berlaku '.($settings->identity()['lsp_name'] ? 'terintegrasi' : '-')],
                ['key' => 'notification', 'label' => 'Notifikasi & Email', 'icon' => 'bi-envelope', 'route' => 'admin.application-settings.notification.edit', 'summary' => ($notification['email_enabled'] ? 'Email aktif' : 'Email nonaktif').' · '.$notification['mail_from_address']],
                ['key' => 'payment', 'label' => 'Pembayaran', 'icon' => 'bi-credit-card', 'route' => 'admin.application-settings.payment.edit', 'summary' => 'Jatuh tempo '.$paymentSettings->dueDays().' hari · gateway '.($gateway->isConfigured() ? 'terkonfigurasi' : 'belum')],
            ],
        ]);
    }
}
