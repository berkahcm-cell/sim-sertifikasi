<?php

namespace App\Modules\AssessmentExecution\Services;

use App\Enums\AssessmentCriterionStatus;
use App\Modules\Assessment\Models\Assessment;
use App\Modules\AssessmentExecution\Models\AssessmentObservation;

/**
 * Menghitung kelengkapan dokumentasi pelaksanaan. Hasilnya bukan persentase
 * kompetensi asesi.
 */
class DocumentationCompletenessService
{
    /**
     * @return array{
     *     ready: bool,
     *     percentage: int,
     *     items: list<array{key: string, label: string, done: bool, detail: string}>,
     *     reasons: list<string>
     * }
     */
    public function evaluate(Assessment $execution): array
    {
        $execution->loadMissing([
            'plan',
            'executionInstruments.responses',
            'criteria',
            'evidences',
            'observations',
        ]);

        $items = [];
        $reasons = [];

        $planDone = $execution->plan !== null
            && filled($execution->plan->objectives)
            && filled($execution->plan->scope)
            && filled($execution->plan->methods);

        $items[] = $this->item('rencana', 'Rencana asesmen', $planDone, $planDone ? 'Tersedia' : 'Belum lengkap');

        if (! $planDone) {
            $reasons[] = 'Rencana asesmen belum lengkap.';
        }

        $requiredInstruments = $execution->executionInstruments->filter(function ($instrument): bool {
            return (bool) ($instrument->instrument_snapshot['sections'] ?? []);
        });

        $incompleteInstruments = $requiredInstruments->reject(fn ($instrument): bool => $instrument->isComplete());

        $instrumentsDone = $requiredInstruments->isEmpty() || $incompleteInstruments->isEmpty();
        $items[] = $this->item(
            'instrumen',
            'Instrumen asesmen',
            $instrumentsDone,
            $requiredInstruments->isEmpty()
                ? 'Belum ada instrumen'
                : ($requiredInstruments->count() - $incompleteInstruments->count()).' dari '.$requiredInstruments->count().' instrumen lengkap',
        );

        if (! $instrumentsDone) {
            $reasons[] = 'Masih ada instrumen wajib yang belum lengkap.';
        }

        $documentedCriteria = $execution->criteria
            ->where('assessment_status', AssessmentCriterionStatus::Documented)
            ->count();
        $criteriaDone = $execution->criteria->isEmpty() || $documentedCriteria > 0;
        $items[] = $this->item(
            'kriteria',
            'Unit kompetensi dan KUK',
            $criteriaDone,
            $documentedCriteria.' dari '.$execution->criteria->count().' KUK terdokumentasi',
        );

        if (! $criteriaDone) {
            $reasons[] = 'Belum ada KUK yang didokumentasikan.';
        }

        $evidenceCount = $execution->evidences->count();
        $evidenceDone = $evidenceCount > 0;
        $items[] = $this->item('bukti', 'Bukti asesmen', $evidenceDone, $evidenceCount.' bukti');

        if (! $evidenceDone) {
            $reasons[] = 'Belum ada bukti asesmen yang dicatat.';
        }

        $observationCount = $execution->observations->count();
        $needsObservation = $this->needsObservation($execution);
        $observationDone = ! $needsObservation || $observationCount > 0;
        $items[] = $this->item(
            'observasi',
            'Observasi dan wawancara',
            $observationDone,
            $observationCount.' catatan',
        );

        if (! $observationDone) {
            $reasons[] = 'Catatan observasi/wawancara belum tersedia.';
        }

        $notesDone = filled($execution->execution_notes);
        $items[] = $this->item('catatan', 'Catatan pelaksanaan', $notesDone, $notesDone ? 'Tersedia' : 'Belum diisi');

        if (! $notesDone) {
            $reasons[] = 'Catatan pelaksanaan belum diisi.';
        }

        $done = collect($items)->where('done', true)->count();
        $percentage = $items === [] ? 0 : (int) round($done / count($items) * 100);

        return [
            'ready' => $reasons === [],
            'percentage' => $percentage,
            'items' => $items,
            'reasons' => $reasons,
        ];
    }

    private function needsObservation(Assessment $execution): bool
    {
        foreach ($execution->executionInstruments as $instrument) {
            $type = $instrument->instrument_snapshot['type'] ?? null;

            if (in_array($type, ['observation', 'interview', 'demonstration'], true)) {
                return true;
            }
        }

        return AssessmentObservation::query()
            ->where('assessment_execution_id', $execution->getKey())
            ->exists();
    }

    /**
     * @return array{key: string, label: string, done: bool, detail: string}
     */
    private function item(string $key, string $label, bool $done, string $detail): array
    {
        return compact('key', 'label', 'done', 'detail');
    }
}
