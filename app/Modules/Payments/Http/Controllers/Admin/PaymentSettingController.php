<?php

namespace App\Modules\Payments\Http\Controllers\Admin;

use App\Models\User;
use App\Modules\Payments\Models\PaymentSetting;
use App\Modules\Payments\Services\PaymentGatewayService;
use App\Modules\Payments\Services\PaymentSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PaymentSettingController extends Controller
{
    public function __construct(
        private readonly PaymentSettingService $settings,
        private readonly PaymentGatewayService $gateway,
    ) {}

    public function edit(): View
    {
        Gate::authorize('view', PaymentSetting::class);

        return view('payments.settings.edit', [
            'setting' => $this->settings->current(),
            'gatewayConfigured' => $this->gateway->isConfigured(),
            'gatewayProvider' => (string) config('sim_serti.payment_gateway_provider', 'null'),
            'canUpdate' => Gate::allows('update', PaymentSetting::class),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('update', PaymentSetting::class);

        $data = $request->validate([
            'bank_name' => ['nullable', 'string', 'max:120'],
            'bank_account_name' => ['nullable', 'string', 'max:150'],
            'bank_account_number' => ['nullable', 'string', 'max:60'],
            'payment_instructions' => ['nullable', 'string', 'max:2000'],
            'due_days' => ['required', 'integer', 'min:0', 'max:365'],
            'allow_cash' => ['nullable', 'boolean'],
            'allow_partial' => ['nullable', 'boolean'],
            'partial_minimum' => ['nullable', 'numeric', 'min:0'],
        ]);

        $data['allow_cash'] = $request->boolean('allow_cash');
        $data['allow_partial'] = $request->boolean('allow_partial');

        /** @var User $actor */
        $actor = $request->user();
        $this->settings->update($data, $actor, $request);

        return redirect()
            ->route('admin.payment-settings.edit')
            ->with('success', 'Pengaturan pembayaran berhasil disimpan.');
    }
}
