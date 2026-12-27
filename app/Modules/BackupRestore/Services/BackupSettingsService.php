<?php

namespace App\Modules\BackupRestore\Services;

use App\Models\SystemSetting;
use App\Models\User;

class BackupSettingsService
{
    public const KEY_DAILY = 'backup.retention.daily_days';

    public const KEY_WEEKLY = 'backup.retention.weekly_days';

    public const KEY_MONTHLY = 'backup.retention.monthly_days';

    public const KEY_MANUAL = 'backup.retention.manual_days';

    public const KEY_DISK = 'backup.storage.default_disk';

    public const KEY_CAPACITY = 'backup.storage.capacity_warning_percent';

    public const KEY_ENCRYPT_DEFAULT = 'backup.storage.encryption_default';

    public const KEY_VERIFY_DEFAULT = 'backup.storage.verify_after_default';

    /** @return array<string, mixed> */
    public function retention(): array
    {
        return [
            'daily_days' => max(1, $this->int(self::KEY_DAILY, (int) config('sim_serti.backup.retention.daily_days', 7))),
            'weekly_days' => max(1, $this->int(self::KEY_WEEKLY, (int) config('sim_serti.backup.retention.weekly_days', 28))),
            'monthly_days' => max(1, $this->int(self::KEY_MONTHLY, (int) config('sim_serti.backup.retention.monthly_days', 365))),
            'manual_days' => max(0, $this->int(self::KEY_MANUAL, (int) config('sim_serti.backup.retention.manual_days', 0))),
        ];
    }

    /** @return array<string, mixed> */
    public function storage(): array
    {
        $disk = $this->string(self::KEY_DISK, (string) config('sim_serti.backup.default_disk', 'backups'));

        if (! array_key_exists($disk, (array) config('sim_serti.backup.disks', []))) {
            $disk = 'backups';
        }

        return [
            'default_disk' => $disk,
            'capacity_warning_percent' => min(99, max(50, $this->int(self::KEY_CAPACITY, (int) config('sim_serti.backup.capacity_warning_percent', 85)))),
            'encryption_default' => $this->bool(self::KEY_ENCRYPT_DEFAULT, false),
            'verify_after_default' => $this->bool(self::KEY_VERIFY_DEFAULT, true),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateRetention(array $data, ?User $actor): void
    {
        $this->put(self::KEY_DAILY, (string) max(1, (int) $data['daily_days']), 'integer', $actor, 'Retensi backup harian (hari)');
        $this->put(self::KEY_WEEKLY, (string) max(1, (int) $data['weekly_days']), 'integer', $actor, 'Retensi backup mingguan (hari)');
        $this->put(self::KEY_MONTHLY, (string) max(1, (int) $data['monthly_days']), 'integer', $actor, 'Retensi backup bulanan (hari)');
        $this->put(self::KEY_MANUAL, (string) max(0, (int) $data['manual_days']), 'integer', $actor, 'Retensi backup manual (0 = tidak dihapus otomatis)');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateStorage(array $data, ?User $actor): void
    {
        $disk = (string) ($data['default_disk'] ?? 'backups');
        if (! array_key_exists($disk, (array) config('sim_serti.backup.disks', []))) {
            $disk = 'backups';
        }

        $this->put(self::KEY_DISK, $disk, 'string', $actor, 'Lokasi penyimpanan backup default');
        $this->put(self::KEY_CAPACITY, (string) min(99, max(50, (int) $data['capacity_warning_percent'])), 'integer', $actor, 'Ambang peringatan kapasitas storage (%)');
        $this->put(self::KEY_ENCRYPT_DEFAULT, ! empty($data['encryption_default']) ? '1' : '0', 'boolean', $actor, 'Enkripsi default backup');
        $this->put(self::KEY_VERIFY_DEFAULT, ! empty($data['verify_after_default']) ? '1' : '0', 'boolean', $actor, 'Verifikasi otomatis setelah backup');
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $setting = SystemSetting::query()->where('key', $key)->first();

        return $setting?->value ?? $default;
    }

    private function int(string $key, int $default): int
    {
        $value = $this->get($key);

        return is_numeric($value) ? (int) $value : $default;
    }

    private function bool(string $key, bool $default): bool
    {
        $value = $this->get($key);

        if ($value === null) {
            return $default;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function string(string $key, string $default): string
    {
        $value = $this->get($key);

        return is_string($value) && $value !== '' ? $value : $default;
    }

    private function put(string $key, string $value, string $type, ?User $actor, string $description): void
    {
        SystemSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'value' => $value,
                'type' => $type,
                'group' => 'backup',
                'description' => $description,
                'is_public' => false,
                'updated_by' => $actor?->getKey(),
            ],
        );
    }
}
