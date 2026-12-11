<?php

namespace App\Modules\SchemeManagement\Services;

use App\Enums\CompetencyUnitStatus;
use App\Models\User;
use App\Modules\SchemeManagement\Models\CompetencyElement;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Models\PerformanceCriterion;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompetencyUnitService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createUnit(array $data, User $actor, Request $request): CompetencyUnit
    {
        return DB::transaction(function () use ($data, $actor, $request): CompetencyUnit {
            $status = CompetencyUnitStatus::tryFrom((string) ($data['status'] ?? '')) ?? CompetencyUnitStatus::Active;

            $unit = CompetencyUnit::create([
                'scheme_id' => $data['scheme_id'],
                'code' => strtoupper(trim((string) $data['code'])),
                'title' => trim((string) $data['title']),
                'description' => $this->nullableString($data['description'] ?? null),
                'standard_reference' => $this->nullableString($data['standard_reference'] ?? null),
                'standard_version' => $this->nullableString($data['standard_version'] ?? null),
                'assessment_reference' => $this->nullableString($data['assessment_reference'] ?? null),
                'sort_order' => $this->resolveSortOrder($data['sort_order'] ?? null, $data['scheme_id']),
                'status' => $status,
                'is_active' => $status->isOperational(),
                'created_by' => $actor->getKey(),
                'updated_by' => $actor->getKey(),
            ]);

            $this->audit->record(
                $actor,
                'competency_unit.created',
                $unit,
                null,
                $this->auditValues($unit),
                "Unit kompetensi {$unit->code} - {$unit->title} dibuat.",
                $request,
            );

            return $unit;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUnit(CompetencyUnit $unit, array $data, User $actor, Request $request): CompetencyUnit
    {
        $schemeId = (int) $data['scheme_id'];
        $code = strtoupper(trim((string) $data['code']));

        if ($unit->hasOperationalHistory()
            && ($schemeId !== (int) $unit->scheme_id || $code !== $unit->code)) {
            throw ValidationException::withMessages([
                'scheme_id' => 'Skema dan kode unit tidak dapat diubah karena unit sudah digunakan dalam proses sertifikasi. Nonaktifkan unit atau buat data referensi baru bila diperlukan.',
            ]);
        }

        $oldValues = $this->auditValues($unit);
        $status = CompetencyUnitStatus::tryFrom((string) ($data['status'] ?? '')) ?? $unit->status;

        return DB::transaction(function () use ($unit, $data, $actor, $request, $oldValues, $schemeId, $code, $status): CompetencyUnit {
            $unit->fill([
                'scheme_id' => $schemeId,
                'code' => $code,
                'title' => trim((string) $data['title']),
                'description' => $this->nullableString($data['description'] ?? null),
                'standard_reference' => $this->nullableString($data['standard_reference'] ?? null),
                'standard_version' => $this->nullableString($data['standard_version'] ?? null),
                'assessment_reference' => $this->nullableString($data['assessment_reference'] ?? null),
                'sort_order' => $this->resolveSortOrder($data['sort_order'] ?? null, $schemeId, $unit->getKey()),
                'status' => $status,
                'is_active' => $status->isOperational(),
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit->record(
                $actor,
                'competency_unit.updated',
                $unit,
                $oldValues,
                $this->auditValues($unit->fresh()),
                "Unit kompetensi {$unit->code} diperbarui.",
                $request,
            );

            return $unit;
        });
    }

    public function changeStatus(CompetencyUnit $unit, CompetencyUnitStatus $status, User $actor, Request $request): CompetencyUnit
    {
        $old = $unit->status->value;
        $oldActive = $unit->is_active;

        if ($old === $status->value) {
            return $unit;
        }

        return DB::transaction(function () use ($unit, $status, $actor, $request, $old, $oldActive): CompetencyUnit {
            $unit->forceFill([
                'status' => $status,
                'is_active' => $status->isOperational(),
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit->record(
                $actor,
                'competency_unit.status_changed',
                $unit,
                ['status' => $old, 'is_active' => $oldActive],
                ['status' => $status->value, 'is_active' => $status->isOperational()],
                "Status unit {$unit->code} diubah menjadi {$status->label()}.",
                $request,
            );

            return $unit;
        });
    }

    public function archiveUnit(CompetencyUnit $unit, User $actor, Request $request): void
    {
        if ($unit->hasOperationalHistory() || $unit->hasReferenceDependencies()) {
            throw ValidationException::withMessages([
                'unit' => 'Unit kompetensi yang sudah digunakan dalam asesmen atau memiliki instrumen tidak boleh dihapus. Nonaktifkan unit agar referensi historis tetap utuh.',
            ]);
        }

        $snapshot = $this->auditValues($unit);

        DB::transaction(function () use ($unit, $actor, $request, $snapshot): void {
            foreach ($unit->elements()->get() as $element) {
                foreach ($element->performanceCriteria()->get() as $criterion) {
                    $criterion->delete();
                }

                $element->delete();
            }

            $unit->delete();

            $this->audit->record(
                $actor,
                'competency_unit.archived',
                $unit,
                $snapshot,
                null,
                "Unit kompetensi {$snapshot['code']} diarsipkan (soft delete).",
                $request,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createElement(CompetencyUnit $unit, array $data, User $actor, Request $request): CompetencyElement
    {
        return DB::transaction(function () use ($unit, $data, $actor, $request): CompetencyElement {
            $element = $unit->elements()->create([
                'code' => $this->nullableString($data['code'] ?? null),
                'title' => trim((string) $data['title']),
                'description' => $this->nullableString($data['description'] ?? null),
                'sort_order' => $this->resolveElementSortOrder($data['sort_order'] ?? null, $unit),
            ]);

            $this->audit->record(
                $actor,
                'competency_element.created',
                $element,
                null,
                $this->elementAuditValues($element),
                "Elemen {$element->title} ditambahkan pada unit {$unit->code}.",
                $request,
            );

            return $element;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateElement(CompetencyElement $element, array $data, User $actor, Request $request): CompetencyElement
    {
        $old = $this->elementAuditValues($element);

        return DB::transaction(function () use ($element, $data, $actor, $request, $old): CompetencyElement {
            $element->fill([
                'code' => $this->nullableString($data['code'] ?? null),
                'title' => trim((string) $data['title']),
                'description' => $this->nullableString($data['description'] ?? null),
                'sort_order' => $this->resolveElementSortOrder($data['sort_order'] ?? null, $element->unit, $element),
            ])->save();

            $this->audit->record(
                $actor,
                'competency_element.updated',
                $element,
                $old,
                $this->elementAuditValues($element->fresh()),
                "Elemen {$element->title} diperbarui.",
                $request,
            );

            return $element;
        });
    }

    public function archiveElement(CompetencyElement $element, User $actor, Request $request): void
    {
        if ($element->hasOperationalHistory() || $element->hasReferenceDependencies()) {
            throw ValidationException::withMessages([
                'element' => 'Elemen yang sudah digunakan dalam asesmen atau memiliki instrumen tidak boleh dihapus. Arsipkan hanya data yang belum dipakai.',
            ]);
        }

        $snapshot = $this->elementAuditValues($element);

        DB::transaction(function () use ($element, $actor, $request, $snapshot): void {
            foreach ($element->performanceCriteria()->get() as $criterion) {
                $criterion->delete();
            }

            $element->delete();

            $this->audit->record(
                $actor,
                'competency_element.archived',
                $element,
                $snapshot,
                null,
                "Elemen {$snapshot['title']} diarsipkan.",
                $request,
            );
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCriterion(CompetencyElement $element, array $data, User $actor, Request $request): PerformanceCriterion
    {
        return DB::transaction(function () use ($element, $data, $actor, $request): PerformanceCriterion {
            $criterion = $element->performanceCriteria()->create([
                'code' => $this->nullableString($data['code'] ?? null),
                'description' => trim((string) $data['description']),
                'sort_order' => $this->resolveCriteriaSortOrder($data['sort_order'] ?? null, $element),
            ]);

            $this->audit->record(
                $actor,
                'performance_criterion.created',
                $criterion,
                null,
                $this->criteriaAuditValues($criterion),
                "KUK ditambahkan pada elemen {$element->title}.",
                $request,
            );

            return $criterion;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCriterion(PerformanceCriterion $criterion, array $data, User $actor, Request $request): PerformanceCriterion
    {
        $old = $this->criteriaAuditValues($criterion);

        return DB::transaction(function () use ($criterion, $data, $actor, $request, $old): PerformanceCriterion {
            $criterion->fill([
                'code' => $this->nullableString($data['code'] ?? null),
                'description' => trim((string) $data['description']),
                'sort_order' => $this->resolveCriteriaSortOrder($data['sort_order'] ?? null, $criterion->element, $criterion),
            ])->save();

            $this->audit->record(
                $actor,
                'performance_criterion.updated',
                $criterion,
                $old,
                $this->criteriaAuditValues($criterion->fresh()),
                'KUK diperbarui.',
                $request,
            );

            return $criterion;
        });
    }

    public function archiveCriterion(PerformanceCriterion $criterion, User $actor, Request $request): void
    {
        if ($criterion->hasOperationalHistory()) {
            throw ValidationException::withMessages([
                'criterion' => 'KUK yang sudah digunakan dalam asesmen atau APL-02 tidak boleh dihapus.',
            ]);
        }

        $snapshot = $this->criteriaAuditValues($criterion);

        DB::transaction(function () use ($criterion, $actor, $request, $snapshot): void {
            $criterion->delete();

            $this->audit->record(
                $actor,
                'performance_criterion.archived',
                $criterion,
                $snapshot,
                null,
                'KUK diarsipkan.',
                $request,
            );
        });
    }

    private function resolveSortOrder(mixed $value, int $schemeId, ?int $ignoreId = null): int
    {
        if ($value !== null && $value !== '') {
            return (int) $value;
        }

        $query = CompetencyUnit::query()->where('scheme_id', $schemeId);

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return (int) $query->max('sort_order') + 1;
    }

    private function resolveElementSortOrder(mixed $value, ?CompetencyUnit $unit, ?CompetencyElement $ignore = null): int
    {
        if ($value !== null && $value !== '') {
            return (int) $value;
        }

        $query = CompetencyElement::query()->where('competency_unit_id', $unit?->getKey());

        if ($ignore) {
            $query->whereKeyNot($ignore->getKey());
        }

        return (int) $query->max('sort_order') + 1;
    }

    private function resolveCriteriaSortOrder(mixed $value, ?CompetencyElement $element, ?PerformanceCriterion $ignore = null): int
    {
        if ($value !== null && $value !== '') {
            return (int) $value;
        }

        $query = PerformanceCriterion::query()->where('competency_element_id', $element?->getKey());

        if ($ignore) {
            $query->whereKeyNot($ignore->getKey());
        }

        return (int) $query->max('sort_order') + 1;
    }

    private function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(CompetencyUnit $unit): array
    {
        return [
            'scheme_id' => $unit->scheme_id,
            'code' => $unit->code,
            'title' => $unit->title,
            'description' => $unit->description,
            'standard_reference' => $unit->standard_reference,
            'standard_version' => $unit->standard_version,
            'assessment_reference' => $unit->assessment_reference,
            'sort_order' => $unit->sort_order,
            'status' => $unit->status?->value,
            'is_active' => $unit->is_active,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function elementAuditValues(CompetencyElement $element): array
    {
        return [
            'competency_unit_id' => $element->competency_unit_id,
            'code' => $element->code,
            'title' => $element->title,
            'description' => $element->description,
            'sort_order' => $element->sort_order,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function criteriaAuditValues(PerformanceCriterion $criterion): array
    {
        return [
            'competency_element_id' => $criterion->competency_element_id,
            'code' => $criterion->code,
            'description' => $criterion->description,
            'sort_order' => $criterion->sort_order,
        ];
    }
}
