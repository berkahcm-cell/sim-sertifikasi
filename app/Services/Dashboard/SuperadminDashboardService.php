<?php

namespace App\Services\Dashboard;

use App\Enums\RegistrationStatus;
use App\Enums\UserRole;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\Certification\Models\Certificate;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\Registration\Models\Registration;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\TUKManagement\Models\Tuk;
use Illuminate\Support\Facades\DB;

class SuperadminDashboardService extends DashboardService
{
    /**
     * @return array<string, mixed>
     */
    public function data(User $user, DateRange $range): array
    {
        return $this->remember($user, 'superadmin', $range, function () use ($range): array {
            $roleCounts = DB::table('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->join('users', 'users.id', '=', 'model_has_roles.model_id')
                ->where('model_has_roles.model_type', User::class)
                ->whereNull('users.deleted_at')
                ->select('roles.name', DB::raw('COUNT(DISTINCT users.id) AS total'))
                ->groupBy('roles.name')
                ->pluck('total', 'name');

            $roleLabels = [];
            $roleData = [];

            foreach (UserRole::cases() as $role) {
                $roleLabels[] = $role->label();
                $roleData[] = (int) ($roleCounts[$role->value] ?? 0);
            }

            $registrationTrend = $this->monthlySeries(Registration::query(), 'registered_at', $range);
            $assessmentTrend = $this->monthlySeries(Assessment::query(), 'created_at', $range);
            $certificateTrend = $this->monthlySeries(
                Certificate::query()->whereNotNull('issued_at'),
                'issued_at',
                $range,
            );
            $registrationStatus = $this->enumDistribution(
                Registration::query(),
                'status',
                RegistrationStatus::cases(),
            );

            $kpis = [
                $this->kpi('Total Pengguna', User::count(), 'bi-people-fill', 'primary', 'Termasuk seluruh role'),
                $this->kpi('Superadmin', (int) ($roleCounts[UserRole::Superadmin->value] ?? 0), 'bi-shield-lock-fill', 'dark'),
                $this->kpi('Admin LSP', (int) ($roleCounts[UserRole::AdminLsp->value] ?? 0), 'bi-person-gear', 'primary'),
                $this->kpi('Direktur', (int) ($roleCounts[UserRole::Direktur->value] ?? 0), 'bi-briefcase-fill', 'info'),
                $this->kpi('Admin Mitra', (int) ($roleCounts[UserRole::AdminMitra->value] ?? 0), 'bi-building-fill', 'success'),
                $this->kpi('Admin TUK', (int) ($roleCounts[UserRole::AdminTuk->value] ?? 0), 'bi-geo-alt-fill', 'success'),
                $this->kpi('Asesor', (int) ($roleCounts[UserRole::Asesor->value] ?? 0), 'bi-person-badge-fill', 'warning'),
                $this->kpi('Asesi', (int) ($roleCounts[UserRole::Asesi->value] ?? 0), 'bi-person-vcard-fill', 'secondary'),
                $this->kpi('Total Mitra', Mitra::count(), 'bi-buildings', 'primary'),
                $this->kpi('Total TUK', Tuk::count(), 'bi-geo-alt', 'info'),
                $this->kpi('Total Skema Sertifikasi', Scheme::count(), 'bi-journal-check', 'success'),
                $this->kpi('Total Pendaftaran', Registration::count(), 'bi-clipboard-plus', 'warning'),
                $this->kpi('Total Asesmen', Assessment::count(), 'bi-clipboard2-check', 'info'),
                $this->kpi('Sertifikat Diterbitkan', Certificate::whereNotNull('issued_at')->count(), 'bi-award-fill', 'success'),
            ];

            $recentUsers = User::with('roles')
                ->latest('created_at')
                ->limit(6)
                ->get()
                ->map(fn (User $row): array => [
                    'nama' => $row->name,
                    'role' => ['text' => $row->roleLabel(), 'variant' => 'info'],
                    'bergabung' => $this->dateTime($row->created_at),
                ])
                ->all();

            $activities = AuditLog::query()
                ->latest('created_at')
                ->limit(8)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'title' => $this->activityLabel($log->action),
                    'description' => trim(($log->actor_name ? $log->actor_name.' — ' : '').($log->summary ?? '-')),
                    'time' => $this->dateTime($log->created_at),
                    'icon' => $this->activityIcon($log->action),
                    'variant' => $this->activityVariant($log->action),
                ])
                ->all();

            $systemChanges = AuditLog::query()
                ->whereIn('action', ['created', 'updated', 'deleted'])
                ->latest('created_at')
                ->limit(8)
                ->get()
                ->map(fn (AuditLog $log): array => [
                    'waktu' => $this->dateTime($log->created_at),
                    'aksi' => ['text' => $this->activityLabel($log->action), 'variant' => $this->activityVariant($log->action)],
                    'entitas' => class_basename((string) $log->entity_type) ?: '-',
                    'ringkasan' => $log->summary ?? '-',
                ])
                ->all();

            return [
                'role' => 'superadmin',
                'title' => 'Dashboard Superadmin',
                'subtitle' => 'Ringkasan seluruh pengguna, mitra, TUK, skema, pendaftaran, asesmen, dan sertifikat.',
                'range' => $range,
                'kpis' => $kpis,
                'charts' => [
                    $this->chart('Distribusi Pengguna per Role', 'doughnut', $roleLabels, [[
                        'label' => 'Pengguna',
                        'data' => $roleData,
                    ]], null, 'Belum ada pengguna pada periode ini.'),
                    $this->chart('Pendaftaran per Bulan', 'line', $registrationTrend['labels'], [[
                        'label' => 'Pendaftaran',
                        'data' => $registrationTrend['data'],
                        'fill' => true,
                    ]]),
                    $this->chart('Asesmen per Bulan', 'bar', $assessmentTrend['labels'], [[
                        'label' => 'Asesmen',
                        'data' => $assessmentTrend['data'],
                    ]]),
                    $this->chart('Sertifikat per Bulan', 'line', $certificateTrend['labels'], [[
                        'label' => 'Sertifikat',
                        'data' => $certificateTrend['data'],
                        'fill' => true,
                    ]]),
                    $this->chart('Distribusi Status Pendaftaran', 'doughnut', $registrationStatus['labels'], [[
                        'label' => 'Pendaftaran',
                        'data' => $registrationStatus['data'],
                    ]]),
                ],
                'tables' => [
                    $this->table('Pengguna Terbaru', [
                        'nama' => 'Nama',
                        'role' => 'Role',
                        'bergabung' => 'Bergabung',
                    ], $recentUsers, 'Belum ada pengguna terdaftar.'),
                    $this->table('Riwayat Perubahan Sistem', [
                        'waktu' => 'Waktu',
                        'aksi' => 'Aksi',
                        'entitas' => 'Entitas',
                        'ringkasan' => 'Ringkasan',
                    ], $systemChanges, 'Belum ada perubahan sistem yang tercatat.'),
                ],
                'activities' => $this->activities($activities),
                'quick_actions' => [
                    $this->shortcut('Manajemen Pengguna', 'bi-people', 'users.index', 'users.view'),
                    $this->shortcut('Role & Permission', 'bi-shield-lock', 'roles.index', 'roles.view'),
                    $this->shortcut('Mitra', 'bi-building', 'mitras.index', 'mitras.view'),
                    $this->shortcut('TUK', 'bi-geo-alt', 'tuks.index', 'tuks.view'),
                    $this->shortcut('Skema Sertifikasi', 'bi-journal-check', 'schemes.index', 'schemes.view'),
                    $this->shortcut('Backup & Restore', 'bi-database-check', 'admin.backup.dashboard', 'backup.view'),
                    $this->shortcut('Pengaturan Aplikasi', 'bi-gear-wide-connected', 'admin.application-settings.dashboard', 'settings.view'),
                ],
            ];
        });
    }

    private function activityLabel(string $action): string
    {
        return match ($action) {
            'created' => 'Data dibuat',
            'updated' => 'Data diperbarui',
            'deleted' => 'Data dihapus',
            'login' => 'Login',
            'logout' => 'Logout',
            default => ucfirst(str_replace('_', ' ', $action)),
        };
    }

    private function activityIcon(string $action): string
    {
        return match ($action) {
            'created' => 'bi-plus-circle',
            'updated' => 'bi-pencil-square',
            'deleted' => 'bi-trash',
            'login' => 'bi-box-arrow-in-right',
            'logout' => 'bi-box-arrow-right',
            default => 'bi-activity',
        };
    }

    private function activityVariant(string $action): string
    {
        return match ($action) {
            'created' => 'success',
            'updated' => 'info',
            'deleted' => 'danger',
            'login', 'logout' => 'secondary',
            default => 'primary',
        };
    }
}
