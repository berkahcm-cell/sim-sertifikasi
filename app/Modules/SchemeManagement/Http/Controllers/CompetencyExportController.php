<?php

namespace App\Modules\SchemeManagement\Http\Controllers;

use App\Models\User;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\UserManagement\Services\AuditLogService;
use App\Support\Rbac\DataScope;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompetencyExportController extends Controller
{
    public function __construct(
        private readonly DataScope $scope,
    ) {}

    public function units(Request $request): StreamedResponse
    {
        Gate::authorize('export', CompetencyUnit::class);

        $filters = $request->validate([
            'scheme_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'max:30'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        $query = $this->scope->competencyUnits($request->user())
            ->with('scheme')
            ->withCount(['elements'])
            ->search($filters['search'] ?? null)
            ->when($filters['scheme_id'] ?? null, fn ($q, $schemeId) => $q->where('scheme_id', $schemeId))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->orderBy('scheme_id')
            ->orderBy('sort_order')
            ->orderBy('code');

        $this->recordExport($request->user(), $request, 'units', $query->count());

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'scheme_code', 'scheme_name', 'unit_code', 'unit_title', 'unit_description',
                'standard_reference', 'standard_version', 'status', 'sort_order', 'element_count',
            ]);

            $query->chunk(200, function ($units) use ($handle): void {
                foreach ($units as $unit) {
                    fputcsv($handle, [
                        $unit->scheme?->code,
                        $unit->scheme?->name,
                        $unit->code,
                        $unit->title,
                        $unit->description,
                        $unit->standard_reference,
                        $unit->standard_version,
                        $unit->status?->value,
                        $unit->sort_order,
                        $unit->elements_count,
                    ]);
                }
            });

            fclose($handle);
        }, 'unit-kompetensi-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function hierarchy(Request $request): StreamedResponse
    {
        Gate::authorize('export', CompetencyUnit::class);

        $filters = $request->validate([
            'scheme_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'string', 'max:30'],
        ]);

        $query = $this->scope->competencyUnits($request->user())
            ->with([
                'scheme',
                'elements' => fn ($q) => $q->with(['performanceCriteria']),
            ])
            ->when($filters['scheme_id'] ?? null, fn ($q, $schemeId) => $q->where('scheme_id', $schemeId))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->orderBy('scheme_id')
            ->orderBy('sort_order')
            ->orderBy('code');

        $this->recordExport($request->user(), $request, 'hierarchy', $query->count());

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'scheme_code', 'scheme_name', 'unit_code', 'unit_title', 'standard_reference',
                'standard_version', 'unit_status', 'element_code', 'element_title',
                'criteria_code', 'criteria_description',
            ]);

            $query->chunk(50, function ($units) use ($handle): void {
                foreach ($units as $unit) {
                    $elements = $unit->elements;

                    if ($elements->isEmpty()) {
                        fputcsv($handle, [
                            $unit->scheme?->code, $unit->scheme?->name, $unit->code, $unit->title,
                            $unit->standard_reference, $unit->standard_version, $unit->status?->value,
                            null, null, null, null,
                        ]);

                        continue;
                    }

                    foreach ($elements as $element) {
                        $criteria = $element->performanceCriteria;

                        if ($criteria->isEmpty()) {
                            fputcsv($handle, [
                                $unit->scheme?->code, $unit->scheme?->name, $unit->code, $unit->title,
                                $unit->standard_reference, $unit->standard_version, $unit->status?->value,
                                $element->code, $element->title, null, null,
                            ]);

                            continue;
                        }

                        foreach ($criteria as $criterion) {
                            fputcsv($handle, [
                                $unit->scheme?->code, $unit->scheme?->name, $unit->code, $unit->title,
                                $unit->standard_reference, $unit->standard_version, $unit->status?->value,
                                $element->code, $element->title, $criterion->code, $criterion->description,
                            ]);
                        }
                    }
                }
            });

            fclose($handle);
        }, 'hierarki-kompetensi-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function recordExport(?User $actor, Request $request, string $type, int $unitCount): void
    {
        // Export dicatat sebagai audit ringan tanpa memuat data sensitif.
        $probe = new CompetencyUnit;
        $probe->setAttribute('id', 0);

        app(AuditLogService::class)->record(
            $actor,
            'competency_units.exported',
            $probe,
            null,
            ['type' => $type, 'unit_count' => $unitCount],
            "Export data unit kompetensi ({$type}) dijalankan.",
            $request,
        );
    }
}
