<?php

namespace App\Modules\AssessmentExecution\Services;

use App\Enums\AssessmentInstrumentStatus;
use App\Enums\AssessmentInstrumentType;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\AssessmentExecution\Models\AssessmentExecutionInstrument;
use App\Modules\SchemeManagement\Models\AssessmentInstrument;
use Illuminate\Database\Eloquent\Collection;

/**
 * Membekukan struktur instrumen pada saat digunakan sehingga perubahan master
 * tidak mengubah dokumen asesmen yang sudah berjalan.
 */
class InstrumentSnapshotService
{
    /**
     * @return array<string, mixed>
     */
    public function snapshot(AssessmentInstrument $instrument): array
    {
        $instrument->loadMissing(['sections.items', 'scheme:id,name', 'unit:id,code,title', 'element:id,code,title']);

        $type = $instrument->instrument_type instanceof AssessmentInstrumentType
            ? $instrument->instrument_type
            : ($instrument->instrument_type
                ? AssessmentInstrumentType::tryFrom((string) $instrument->instrument_type)
                : AssessmentInstrumentType::tryFrom((string) $instrument->type));

        return [
            'instrument_id' => $instrument->getKey(),
            'code' => $instrument->code,
            'title' => $instrument->title,
            'version' => $instrument->version ?: '1.0',
            'type' => $type?->value ?? (string) $instrument->type,
            'type_label' => $type?->label() ?? ucfirst((string) $instrument->type),
            'description' => $instrument->description,
            'instructions' => $instrument->instructions,
            'method' => $instrument->method,
            'scheme' => [
                'id' => $instrument->scheme?->getKey(),
                'name' => $instrument->scheme?->name,
            ],
            'unit' => $instrument->unit ? [
                'id' => $instrument->unit->getKey(),
                'code' => $instrument->unit->code,
                'title' => $instrument->unit->title,
            ] : null,
            'element' => $instrument->element ? [
                'id' => $instrument->element->getKey(),
                'code' => $instrument->element->code,
                'title' => $instrument->element->title,
            ] : null,
            'sections' => $instrument->sections->map(fn ($section): array => [
                'id' => $section->getKey(),
                'title' => $section->title,
                'description' => $section->description,
                'sequence' => $section->sequence,
                'is_required' => (bool) $section->is_required,
                'items' => $section->items->map(fn ($item): array => [
                    'id' => $item->getKey(),
                    'item_code' => $item->item_code,
                    'question' => $item->question,
                    'instruction' => $item->instruction,
                    'response_type' => $item->response_type?->value ?? (string) $item->response_type,
                    'options' => $item->options ?? [],
                    'is_required' => (bool) $item->is_required,
                    'sequence' => $item->sequence,
                    'related_competency_unit_id' => $item->related_competency_unit_id,
                    'related_competency_element_id' => $item->related_competency_element_id,
                    'related_performance_criteria_id' => $item->related_performance_criteria_id,
                ])->all(),
            ])->all(),
            'captured_at' => now()->toIso8601String(),
        ];
    }

    public function attach(Assessment $execution, AssessmentInstrument $instrument, ?int $actorId = null): AssessmentExecutionInstrument
    {
        $existing = $execution->executionInstruments()
            ->where('assessment_instrument_id', $instrument->getKey())
            ->first();

        if ($existing) {
            return $existing;
        }

        return $execution->executionInstruments()->create([
            'assessment_instrument_id' => $instrument->getKey(),
            'instrument_version' => $instrument->version ?: '1.0',
            'instrument_snapshot' => $this->snapshot($instrument),
            'status' => 'pending',
            'filled_by' => $actorId,
        ]);
    }

    /**
     * Instrumen aktif yang sesuai skema/versi dan masih berlaku pada tanggal
     * asesmen.
     *
     * @return Collection<int, AssessmentInstrument>
     */
    public function availableInstruments(int $schemeId, ?int $schemeVersionId, ?string $assessmentDate = null)
    {
        $date = $assessmentDate ?: now()->toDateString();

        return AssessmentInstrument::query()
            ->where('scheme_id', $schemeId)
            ->where(function ($query) use ($schemeVersionId): void {
                $query->whereNull('scheme_version_id');

                if ($schemeVersionId) {
                    $query->orWhere('scheme_version_id', $schemeVersionId);
                }
            })
            ->where(function ($query): void {
                $query->where('status', AssessmentInstrumentStatus::Active->value)
                    ->orWhere(function ($query): void {
                        $query->whereNull('status')->where('is_active', true);
                    });
            })
            ->where(function ($query) use ($date): void {
                $query->whereNull('effective_date')->orWhereDate('effective_date', '<=', $date);
            })
            ->where(function ($query) use ($date): void {
                $query->whereNull('expired_date')->orWhereDate('expired_date', '>=', $date);
            })
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get();
    }
}
