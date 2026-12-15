<?php

namespace App\Modules\AssessmentExecution\Services;

use App\Enums\AssessmentInstrumentStatus;
use App\Models\User;
use App\Modules\AssessmentExecution\Models\AssessmentInstrumentItem;
use App\Modules\AssessmentExecution\Models\AssessmentInstrumentSection;
use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssessmentInstrumentService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): AssessmentInstrument
    {
        return DB::transaction(function () use ($data, $actor, $request): AssessmentInstrument {
            $instrument = AssessmentInstrument::create([
                ...$this->instrumentPayload($data),
                'created_by' => $actor->getKey(),
            ]);

            $this->syncStructure($instrument, $data['sections'] ?? []);

            $this->audit->record($actor, 'assessment_instrument.created', $instrument, null, [
                'code' => $instrument->code,
                'version' => $instrument->version,
            ], 'Membuat master instrumen asesmen.', $request);

            return $instrument->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AssessmentInstrument $instrument, array $data, User $actor, Request $request): AssessmentInstrument
    {
        return DB::transaction(function () use ($instrument, $data, $actor, $request): AssessmentInstrument {
            $old = $instrument->only(['code', 'title', 'version', 'status', 'instrument_type']);

            $instrument->fill($this->instrumentPayload($data))->save();
            $this->syncStructure($instrument, $data['sections'] ?? []);

            $this->audit->record($actor, 'assessment_instrument.updated', $instrument, $old, [
                'code' => $instrument->code,
                'version' => $instrument->version,
            ], 'Memperbarui master instrumen asesmen.', $request);

            return $instrument->refresh();
        });
    }

    public function archive(AssessmentInstrument $instrument, User $actor, Request $request): AssessmentInstrument
    {
        $old = $instrument->status?->value;

        $instrument->forceFill([
            'status' => AssessmentInstrumentStatus::Archived,
            'is_active' => false,
        ])->save();

        $this->audit->record($actor, 'assessment_instrument.archived', $instrument, ['status' => $old], [
            'status' => AssessmentInstrumentStatus::Archived->value,
        ], 'Mengarsipkan master instrumen asesmen.', $request);

        return $instrument;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function instrumentPayload(array $data): array
    {
        return [
            'scheme_id' => $data['scheme_id'],
            'scheme_version_id' => $data['scheme_version_id'] ?? null,
            'code' => $data['code'],
            'title' => $data['title'],
            'instrument_type' => $data['instrument_type'],
            'type' => $data['instrument_type'],
            'version' => $data['version'],
            'status' => $data['status'],
            'description' => $data['description'] ?? null,
            'method' => $data['method'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'effective_date' => $data['effective_date'] ?? null,
            'expired_date' => $data['expired_date'] ?? null,
            'is_active' => $data['status'] === AssessmentInstrumentStatus::Active->value,
        ];
    }

    /**
     * Master instrumen hanya boleh diubah selama belum dipakai pelaksanaan.
     * Setelah dipakai, struktur asesmen memakai snapshot sehingga perubahan
     * master tidak mengubah dokumen yang sudah berjalan.
     *
     * @param  array<int, array<string, mixed>>  $sections
     */
    private function syncStructure(AssessmentInstrument $instrument, array $sections): void
    {
        if ($instrument->sections()->exists()
            && DB::table('assessment_execution_instruments')
                ->where('assessment_instrument_id', $instrument->getKey())
                ->exists()
            && $instrument->wasRecentlyCreated === false
            && ! $this->structureChanged($instrument, $sections)) {
            return;
        }

        $keepSectionIds = [];
        $keepItemIds = [];

        foreach (array_values($sections) as $sectionIndex => $sectionData) {
            $section = AssessmentInstrumentSection::query()->updateOrCreate(
                [
                    'assessment_instrument_id' => $instrument->getKey(),
                    'sequence' => $sectionIndex + 1,
                ],
                [
                    'title' => $sectionData['title'],
                    'description' => $sectionData['description'] ?? null,
                    'is_required' => (bool) ($sectionData['is_required'] ?? true),
                ],
            );

            $keepSectionIds[] = $section->getKey();

            foreach (array_values($sectionData['items'] ?? []) as $itemIndex => $itemData) {
                $this->assertSafeOptions($itemData);

                $item = AssessmentInstrumentItem::query()->updateOrCreate(
                    [
                        'assessment_instrument_section_id' => $section->getKey(),
                        'item_code' => $itemData['item_code'],
                    ],
                    [
                        'question' => $itemData['question'],
                        'instruction' => $itemData['instruction'] ?? null,
                        'response_type' => $itemData['response_type'],
                        'options' => $this->normalizeOptions($itemData['options'] ?? null),
                        'is_required' => (bool) ($itemData['is_required'] ?? true),
                        'sequence' => $itemIndex + 1,
                        'related_competency_unit_id' => $itemData['related_competency_unit_id'] ?? null,
                        'related_competency_element_id' => $itemData['related_competency_element_id'] ?? null,
                        'related_performance_criteria_id' => $itemData['related_performance_criteria_id'] ?? null,
                    ],
                );

                $keepItemIds[] = $item->getKey();
            }
        }

        AssessmentInstrumentItem::query()
            ->whereHas('section', fn ($q) => $q->where('assessment_instrument_id', $instrument->getKey()))
            ->when($keepItemIds !== [], fn ($q) => $q->whereNotIn('id', $keepItemIds))
            ->delete();

        AssessmentInstrumentSection::query()
            ->where('assessment_instrument_id', $instrument->getKey())
            ->when($keepSectionIds !== [], fn ($q) => $q->whereNotIn('id', $keepSectionIds))
            ->delete();
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     */
    private function structureChanged(AssessmentInstrument $instrument, array $sections): bool
    {
        $existing = $instrument->sections()->withCount('items')->get();

        return $existing->count() !== count($sections)
            || $existing->sum('items_count') !== collect($sections)->sum(fn (array $s): int => count($s['items'] ?? []));
    }

    /**
     * Opsi jawaban hanya berupa daftar teks. Kode/script tidak diizinkan.
     *
     * @param  array<string, mixed>  $item
     */
    private function assertSafeOptions(array $item): void
    {
        foreach (($item['options'] ?? []) as $option) {
            if (! is_string($option) || preg_match('/<\s*script|javascript:|on\w+\s*=/i', $option)) {
                throw ValidationException::withMessages([
                    'sections' => 'Opsi jawaban instrumen tidak boleh memuat kode atau script.',
                ]);
            }
        }
    }

    /**
     * @param  array<int, mixed>|null  $options
     * @return list<string>|null
     */
    private function normalizeOptions(?array $options): ?array
    {
        if ($options === null) {
            return null;
        }

        return array_values(array_map(static fn ($value): string => (string) $value, $options));
    }
}
