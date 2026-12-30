<?php

namespace App\Modules\PhysicalCertificationAdministration\Services;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentChecklist;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentChecklistItem;
use App\Modules\PhysicalCertificationAdministration\Support\ChecklistCategory;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PhysicalChecklistService
{
    public function __construct(private readonly AuditLogService $audit) {}

    public function ensureChecklist(User $actor, AssessmentSchedule $schedule, string $type = 'administrasi_kegiatan', ?Request $request = null): PhysicalDocumentChecklist
    {
        $checklist = PhysicalDocumentChecklist::query()
            ->where('assessment_schedule_id', $schedule->id)
            ->where('checklist_type', $type)
            ->first();

        if ($checklist) {
            return $checklist;
        }

        return DB::transaction(function () use ($actor, $schedule, $type, $request): PhysicalDocumentChecklist {
            $checklist = PhysicalDocumentChecklist::create([
                'assessment_schedule_id' => $schedule->id,
                'checklist_type' => $type,
                'title' => 'Checklist Kelengkapan Administrasi - '.($schedule->schedule_number ?: '#'.$schedule->id),
                'scheme_id' => $schedule->scheme_id,
                'activity_type' => $schedule->mode,
                'status' => 'draft',
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
            ]);

            $this->seedItems($checklist, $schedule);

            $this->audit->recordEvent($actor, 'physical_admin.checklist_created', $checklist->getMorphClass(), $checklist->id, null, [
                'user_id' => $actor->id,
                'role' => $actor->preferredRole()?->value,
                'schedule_id' => $schedule->id,
                'checklist_type' => $type,
            ], 'Membuat checklist kelengkapan laporan.', $request);

            return $checklist->refresh()->load('items');
        });
    }

    private function seedItems(PhysicalDocumentChecklist $checklist, AssessmentSchedule $schedule): void
    {
        $defaults = (array) config('sim_serti.physical_admin.checklist_defaults', []);
        $overrides = $this->requirementOverrides($schedule);
        $sort = 1;

        foreach (ChecklistCategory::cases() as $category) {
            foreach ((array) ($defaults[$category->value] ?? []) as $definition) {
                $label = (string) ($definition['label'] ?? '');
                if ($label === '') {
                    continue;
                }
                $required = (bool) ($definition['required'] ?? false);
                if (array_key_exists($label, $overrides)) {
                    $required = (bool) $overrides[$label];
                }

                $checklist->items()->create([
                    'category' => $category->value,
                    'label' => $label,
                    'is_required' => $required,
                    'is_completed' => false,
                    'sort_order' => $sort++,
                ]);
            }
        }
    }

    /**
     * Konfigurasi per skema (program) atau tipe kegiatan; bukan kewajiban universal.
     *
     * @return array<string, bool>
     */
    public function requirementOverrides(AssessmentSchedule $schedule): array
    {
        $overrides = [];
        $config = (array) config('sim_serti.physical_admin.checklist_overrides', []);

        foreach ([
            'scheme_'.($schedule->scheme_id ?? 'none'),
            'activity_'.($schedule->mode ?: 'default'),
            (string) $schedule->scheme_id,
            (string) ($schedule->mode ?: ''),
        ] as $key) {
            if ($key !== '' && isset($config[$key]) && is_array($config[$key])) {
                $overrides = array_merge($overrides, $config[$key]);
            }
        }

        return $overrides;
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function updateItems(PhysicalDocumentChecklist $checklist, array $items, User $actor, ?Request $request = null): PhysicalDocumentChecklist
    {
        if ($checklist->status === 'final') {
            throw ValidationException::withMessages(['checklist' => 'Checklist final tidak dapat diubah.']);
        }

        DB::transaction(function () use ($checklist, $items, $actor, $request): void {
            $old = $checklist->items->map->only(['id', 'label', 'is_required', 'is_completed', 'notes'])->all();

            foreach ($items as $id => $data) {
                $item = $checklist->items()->whereKey((int) $id)->first();
                if (! $item) {
                    continue;
                }

                $completed = array_key_exists('is_completed', (array) $data) ? (bool) $data['is_completed'] : $item->is_completed;
                $item->fill([
                    'label' => trim((string) ($data['label'] ?? $item->label)) ?: $item->label,
                    'is_required' => array_key_exists('is_required', (array) $data) ? (bool) $data['is_required'] : $item->is_required,
                    'is_completed' => $completed,
                    'notes' => array_key_exists('notes', (array) $data) ? (trim((string) $data['notes']) ?: null) : $item->notes,
                    'completed_by' => $completed ? ($item->completed_by ?? $actor->getKey()) : null,
                    'completed_at' => $completed ? ($item->completed_at ?? now()) : null,
                ])->save();
            }

            if (! empty($dataNew = $items['new'] ?? null) && is_array($dataNew)) {
                $label = trim((string) ($dataNew['label'] ?? ''));
                if ($label !== '') {
                    $checklist->items()->create([
                        'category' => in_array($dataNew['category'] ?? '', ChecklistCategory::values(), true) ? $dataNew['category'] : 'before',
                        'label' => $label,
                        'is_required' => (bool) ($dataNew['is_required'] ?? false),
                        'is_completed' => false,
                        'sort_order' => ((int) $checklist->items()->max('sort_order')) + 1,
                    ]);
                }
            }

            $checklist->updated_by = $actor->getKey();
            $checklist->save();

            $this->audit->record($actor, 'physical_admin.checklist_updated', $checklist, ['items' => $old], ['items' => $checklist->refresh()->items->map->only(['id', 'label', 'is_required', 'is_completed', 'notes'])->all()], 'Memperbarui checklist kelengkapan laporan.', $request);
        });

        return $checklist->refresh()->load('items');
    }

    public function finalize(PhysicalDocumentChecklist $checklist, User $actor, ?Request $request = null): PhysicalDocumentChecklist
    {
        if ($checklist->status === 'final') {
            return $checklist;
        }

        $checklist->loadMissing('items');
        if (! $checklist->isComplete()) {
            throw ValidationException::withMessages(['checklist' => 'Checklist belum lengkap: semua butir wajib harus dicentang selesai sebelum difinalisasi.']);
        }

        $checklist->fill(['status' => 'final', 'finalized_at' => now(), 'updated_by' => $actor->getKey()])->save();
        $this->audit->recordEvent($actor, 'physical_admin.checklist_finalized', $checklist->getMorphClass(), $checklist->id, null, ['schedule_id' => $checklist->assessment_schedule_id, 'role' => $actor->preferredRole()?->value], 'Memfinalisasi checklist kelengkapan laporan.', $request);

        return $checklist->refresh()->load('items');
    }
}
