<?php

namespace App\Modules\SchemeManagement\Http\Controllers;

use App\Enums\SchemeDocumentType;
use App\Models\User;
use App\Modules\SchemeManagement\Http\Requests\StoreSchemeDocumentRequest;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\SchemeManagement\Services\SchemeDocumentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SchemeDocumentController extends Controller
{
    public function __construct(
        private readonly SchemeDocumentService $documents,
    ) {}

    public function index(Request $request, Scheme $scheme): View
    {
        Gate::authorize('view', $scheme);

        return view('schemes.documents', [
            'scheme' => $scheme,
            'documents' => $scheme->documents()->with('uploader')->latest()->get(),
            'types' => SchemeDocumentType::options(),
            'maxKb' => (int) config('sim_serti.scheme_document_max_kb', 5120),
            'allowedMimes' => config('sim_serti.scheme_document_mimes', 'pdf,jpg,jpeg,png,doc,docx'),
            'canManage' => $request->user()?->can('manageDocuments', $scheme) ?? false,
        ]);
    }

    public function store(StoreSchemeDocumentRequest $request, Scheme $scheme): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $replaces = null;

        if ($request->filled('replace_document_id')) {
            $replaces = $scheme->documents()
                ->whereKey((int) $request->validated('replace_document_id'))
                ->firstOrFail();
        }

        $this->documents->store(
            $scheme,
            $request->file('document'),
            SchemeDocumentType::from($request->validated('type')),
            $request->validated('notes'),
            $actor,
            $request,
            $replaces,
        );

        return redirect()->route('schemes.documents.index', $scheme)
            ->with('success', $replaces
                ? 'Dokumen skema berhasil diganti pada penyimpanan privat.'
                : 'Dokumen skema berhasil diunggah ke penyimpanan privat.');
    }

    public function download(Request $request, Scheme $scheme, int $document): StreamedResponse
    {
        Gate::authorize('downloadDocument', $scheme);

        $file = $scheme->documents()->whereKey($document)->firstOrFail();
        $disk = Storage::disk($file->disk);

        abort_unless($disk->exists($file->path), 404);

        return $disk->download($file->path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(Request $request, Scheme $scheme, int $document): RedirectResponse
    {
        Gate::authorize('manageDocuments', $scheme);

        $file = $scheme->documents()->whereKey($document)->firstOrFail();

        /** @var User $actor */
        $actor = $request->user();

        $this->documents->delete($scheme, $file, $actor, $request);

        return redirect()->route('schemes.documents.index', $scheme)
            ->with('success', 'Dokumen skema berhasil dihapus dan aktivitasnya dicatat.');
    }
}
