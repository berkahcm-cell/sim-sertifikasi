<?php

namespace App\Modules\Payments\Services;

use App\Models\User;
use App\Modules\Payments\Models\PaymentSetting;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pengaturan pembayaran tingkat LSP (rekening, jatuh tempo, kebijakan tunai
 * dan pembayaran sebagian). Nilai disimpan di database agar dapat diubah
 * Admin LSP tanpa deploy ulang, dengan nilai awal dari config.
 */
class PaymentSettingService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function current(): PaymentSetting
    {
        $setting = PaymentSetting::query()->orderBy('id')->first();

        if ($setting) {
            return $setting;
        }

        $defaults = (array) config('sim_serti.payment_default_settings', []);

        return PaymentSetting::create([
            'bank_name' => $defaults['bank_name'] ?? null,
            'bank_account_name' => $defaults['bank_account_name'] ?? null,
            'bank_account_number' => $defaults['bank_account_number'] ?? null,
            'payment_instructions' => $defaults['payment_instructions'] ?? null,
            'due_days' => (int) ($defaults['due_days'] ?? config('sim_serti.invoice_default_due_days', 7)),
            'allow_cash' => (bool) ($defaults['allow_cash'] ?? config('sim_serti.payment_allow_cash', true)),
            'allow_partial' => (bool) ($defaults['allow_partial'] ?? config('sim_serti.payment_allow_partial', true)),
            'partial_minimum' => (float) ($defaults['partial_minimum'] ?? config('sim_serti.payment_partial_minimum', 0)),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(array $data, User $actor, Request $request): PaymentSetting
    {
        return DB::transaction(function () use ($data, $actor, $request): PaymentSetting {
            $setting = PaymentSetting::query()->lockForUpdate()->first() ?? $this->current();

            $old = $setting->only([
                'bank_name', 'bank_account_name', 'bank_account_number',
                'payment_instructions', 'due_days', 'allow_cash', 'allow_partial', 'partial_minimum',
            ]);

            $setting->fill([
                'bank_name' => $data['bank_name'] ?? $setting->bank_name,
                'bank_account_name' => $data['bank_account_name'] ?? $setting->bank_account_name,
                'bank_account_number' => $data['bank_account_number'] ?? $setting->bank_account_number,
                'payment_instructions' => $data['payment_instructions'] ?? $setting->payment_instructions,
                'due_days' => (int) ($data['due_days'] ?? $setting->due_days),
                'allow_cash' => (bool) ($data['allow_cash'] ?? $setting->allow_cash),
                'allow_partial' => (bool) ($data['allow_partial'] ?? $setting->allow_partial),
                'partial_minimum' => (float) ($data['partial_minimum'] ?? $setting->partial_minimum),
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit->record(
                $actor,
                'payment_setting.updated',
                $setting,
                $old,
                $setting->only(array_keys($old)),
                'Memperbarui pengaturan pembayaran LSP.',
                $request,
            );

            return $setting->refresh();
        });
    }

    public function dueDays(): int
    {
        return max(0, (int) $this->current()->due_days);
    }

    public function allowCash(): bool
    {
        return (bool) $this->current()->allow_cash;
    }

    public function allowPartial(): bool
    {
        return (bool) $this->current()->allow_partial;
    }

    public function partialMinimum(): float
    {
        return max(0, (float) $this->current()->partial_minimum);
    }
}
