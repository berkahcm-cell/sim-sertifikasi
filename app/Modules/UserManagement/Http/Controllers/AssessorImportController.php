<?php

namespace App\Modules\UserManagement\Http\Controllers;

use App\Models\User;
use App\Modules\UserManagement\Http\Requests\ApplyAssessorImportMappingRequest;
use App\Modules\UserManagement\Http\Requests\ConfirmAssessorImportRequest;
use App\Modules\UserManagement\Http\Requests\PreviewAssessorImportRequest;
use App\Modules\UserManagement\Models\Assessor;
use App\Modules\UserManagement\Models\AssessorImportBatch;
use App\Modules\UserManagement\Services\AssessorImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssessorImportController extends Controller
{
    public function __construct(private readonly AssessorImportService $imports) {}

    public function index(Request $request): View
    {
        Gate::authorize('import', Assessor::class);

        return view('assessors.import', [
            'batches' => AssessorImportBatch::query()
                ->with('user:id,name')
                ->latest('id')
                ->limit(25)
                ->get(),
            'templateLabels' => AssessorImportService::TEMPLATE_LABELS,
            'templateFields' => AssessorImportService::TEMPLATE_FIELDS,
        ]);
    }

    public function template(Request $request): StreamedResponse
    {
        Gate::authorize('import', Assessor::class);

        if ($request->query('format') === 'csv') {
            $content = "\xEF\xBB\xBF".$this->imports->templateCsv();

            return response()->streamDownload(static function () use ($content): void {
                echo $content;
            }, 'template-impor-asesor.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $content = $this->imports->templateXlsx();

        return response()->streamDownload(static function () use ($content): void {
            echo $content;
        }, 'template-impor-asesor.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function preview(PreviewAssessorImportRequest $request): View
    {
        Gate::authorize('import', Assessor::class);

        /** @var User $actor */
        $actor = $request->user();

        $result = $this->imports->preview($request->file('file'), $actor, $request, [
            'mode' => $request->validated('mode'),
            'create_account' => $request->has('create_account') ? $request->boolean('create_account') : true,
        ]);

        if ($result['needs_mapping']) {
            return view('assessors.import-mapping', [
                'batch' => $result['batch'],
                'headers' => $result['headers'],
                'mapping' => $result['mapping'],
                'mode' => $result['mode'],
                'templateFields' => AssessorImportService::TEMPLATE_FIELDS,
                'templateLabels' => array_combine(
                    AssessorImportService::TEMPLATE_FIELDS,
                    AssessorImportService::TEMPLATE_LABELS,
                ),
            ]);
        }

        return view('assessors.import-preview', [
            'batch' => $result['batch'],
            'rows' => array_slice($result['rows'], 0, 100),
            'summary' => $result['summary'],
            'mode' => $result['mode'],
        ]);
    }

    public function applyMapping(ApplyAssessorImportMappingRequest $request): View|RedirectResponse
    {
        Gate::authorize('import', Assessor::class);

        /** @var User $actor */
        $actor = $request->user();
        $batch = AssessorImportBatch::query()
            ->where('token', (string) $request->validated('batch_token'))
            ->where('user_id', $actor->getKey())
            ->firstOrFail();

        $mapping = array_filter(
            (array) $request->validated('mapping'),
            static fn ($value): bool => $value !== null && $value !== '',
        );

        try {
            $result = $this->imports->applyMapping($batch, $mapping, $request->validated('mode'), $actor, $request);
        } catch (ValidationException $exception) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($exception->errors());
        }

        return view('assessors.import-preview', [
            'batch' => $result['batch'],
            'rows' => array_slice($result['rows'], 0, 100),
            'summary' => $result['summary'],
            'mode' => $result['mode'],
        ]);
    }

    public function confirm(ConfirmAssessorImportRequest $request): RedirectResponse
    {
        Gate::authorize('import', Assessor::class);

        /** @var User $actor */
        $actor = $request->user();
        $batch = AssessorImportBatch::query()
            ->where('token', (string) $request->validated('batch_token'))
            ->where('user_id', $actor->getKey())
            ->firstOrFail();

        $result = $this->imports->confirm($batch, $actor, $request);
        $fresh = $result['batch'];

        $message = $result['queued']
            ? 'Impor besar masuk antrean proses. Pantau status batch pada daftar di bawah.'
            : "Impor selesai: {$fresh->imported_rows} asesor dibuat nonaktif, ".((int) $fresh->updated_rows)." diperbarui, {$fresh->skipped_rows} baris dilewati.";

        return redirect()
            ->route('assessors.import.index')
            ->with('success', $message);
    }

    public function report(Request $request, string $token): StreamedResponse
    {
        Gate::authorize('import', Assessor::class);

        /** @var User $actor */
        $actor = $request->user();
        $batch = AssessorImportBatch::query()->where('token', $token)->firstOrFail();

        return $this->imports->report($batch, $actor, $request);
    }
}
