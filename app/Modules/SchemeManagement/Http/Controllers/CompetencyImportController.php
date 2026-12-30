<?php

namespace App\Modules\SchemeManagement\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Modules\SchemeManagement\Http\Requests\PreviewCompetencyImportRequest;
use App\Modules\SchemeManagement\Models\CompetencyUnit;
use App\Modules\SchemeManagement\Services\CompetencyImportService;
use App\Support\Rbac\DataScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CompetencyImportController extends Controller
{
    private const SESSION_KEY = 'competency_import_preview';

    public function __construct(
        private readonly CompetencyImportService $imports,
        private readonly DataScope $scope,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('import', CompetencyUnit::class);

        return view('competency-units.import', [
            'headers' => CompetencyImportService::HEADERS,
            'history' => $this->historyQuery()->latest('created_at')->limit(5)->get(),
            'schemes' => $this->scope->schemes($request->user())->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function template(): StreamedResponse
    {
        Gate::authorize('import', CompetencyUnit::class);

        return $this->csvDownload('template-import-unit-kompetensi.csv', function ($handle): void {
            $this->writeBom($handle);
            fputcsv($handle, CompetencyImportService::HEADERS);
            fputcsv($handle, [
                'SKM-CONTOH', 'UNIT-CONTOH', 'Judul unit contoh', 'Deskripsi singkat unit',
                'SKKNI Contoh', '2018', 'aktif', '1', 'Elemen contoh', 'Deskripsi elemen',
                '1.1', 'Contoh kriteria unjuk kerja.',
                'Skema Contoh Import', 'okupasi', '1.0', 'Deskripsi skema contoh.', 'Persyaratan skema contoh.',
                'DOK-CONTOH-001', now()->toDateString(), now()->addYear()->toDateString(),
            ]);
        });
    }

    public function preview(PreviewCompetencyImportRequest $request): RedirectResponse|View
    {
        Gate::authorize('import', CompetencyUnit::class);

        $payload = $this->imports->preview($request->file('file'));

        $request->session()->put(self::SESSION_KEY, $payload);

        return view('competency-units.import-preview', [
            'payload' => $payload,
            'headers' => CompetencyImportService::HEADERS,
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        Gate::authorize('import', CompetencyUnit::class);

        $payload = $request->session()->pull(self::SESSION_KEY);

        if (! is_array($payload)) {
            return redirect()->route('competency-units.import')
                ->withErrors(['import' => 'Sesi pratinjau import tidak ditemukan atau sudah kedaluwarsa. Silakan unggah ulang berkas.']);
        }

        /** @var User $actor */
        $actor = $request->user();

        $result = $this->imports->commit($payload, $actor, $request);

        return redirect()->route('competency-units.index')
            ->with('success', "Import selesai: {$result['schemes']} skema, {$result['units']} unit, {$result['elements']} elemen, {$result['criteria']} KUK dibuat.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        Gate::authorize('import', CompetencyUnit::class);

        $request->session()->forget(self::SESSION_KEY);

        return redirect()->route('competency-units.import')
            ->with('success', 'Pratinjau import dibatalkan. Tidak ada data yang disimpan.');
    }

    public function history(): View
    {
        Gate::authorize('import', CompetencyUnit::class);

        return view('competency-units.import-history', [
            'history' => $this->historyQuery()->latest('created_at')->paginate(20),
        ]);
    }

    private function historyQuery()
    {
        return AuditLog::query()->where('action', 'competency.imported');
    }

    /**
     * @param  callable(resource): void  $writer
     */
    private function csvDownload(string $filename, callable $writer): StreamedResponse
    {
        return response()->streamDownload(function () use ($writer): void {
            $handle = fopen('php://output', 'w');
            $writer($handle);
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  resource  $handle
     */
    private function writeBom($handle): void
    {
        fwrite($handle, "\xEF\xBB\xBF");
    }
}
