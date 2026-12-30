<?php

namespace App\Modules\PhysicalCertificationAdministration\Services;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentRecord;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackage;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalReportPackageItem;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentStatus;
use App\Modules\PhysicalCertificationAdministration\Support\DocumentType;
use App\Modules\PhysicalCertificationAdministration\Support\PackageType;
use App\Modules\Scheduling\Models\AssessmentSchedule;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Paket laporan fisik: memilih dokumen, menyusun urutan, memvalidasi
 * kelengkapan, mengecualikan draft/belum disetujui, dan menghasilkan PDF
 * gabungan di penyimpanan privat.
 */
final class PhysicalReportPackageService
{
    public function __construct(
        private readonly PhysicalPrintService $printer,
        private readonly PhysicalDocumentNumberService $numbers,
        private readonly PhysicalSourceDataService $source,
        private readonly AuditLogService $audit,
    ) {}

    public function createDraft(User $actor, AssessmentSchedule $schedule, PackageType $type, ?string $title = null, ?Request $request = null): PhysicalReportPackage
    {
        return DB::transaction(function () use ($actor, $schedule, $type, $title, $request): PhysicalReportPackage {
            $package = PhysicalReportPackage::create([
                'package_type' => $type->value,
                'title' => $title ?: $type->label().' - '.($schedule->schedule_number ?: '#'.$schedule->id),
                'assessment_schedule_id' => $schedule->id,
                'tuk_id' => $schedule->tuk_id,
                'scheme_id' => $schedule->scheme_id,
                'status' => 'draft',
                'created_by' => $actor->getKey(),
            ]);

            $this->rebuildItems($package, $schedule, $type);

            $this->audit->recordEvent($actor, 'physical_admin.package_created', $package->getMorphClass(), $package->id, null, [
                'user_id' => $actor->id,
                'role' => $actor->preferredRole()?->value,
                'schedule_id' => $schedule->id,
                'tuk_id' => $schedule->tuk_id,
                'package_type' => $type->value,
            ], 'Membuat draf paket laporan fisik.', $request);

            return $package->refresh()->load('items');
        });
    }

    public function rebuildItems(PhysicalReportPackage $package, AssessmentSchedule $schedule, PackageType $type, ?Request $request = null): PhysicalReportPackage
    {
        $this->assertDraft($package);
        $existingOrder = $package->items()->get()->keyBy(fn ($i) => $i->document_type.':'.($i->physical_document_record_id ?? 0));

        $package->items()->delete();
        $sort = 1;
        $warnings = [];

        foreach ($type->requiredDocuments() as $definition) {
            $docType = $definition['type'];
            $required = (bool) $definition['required'];
            $records = PhysicalDocumentRecord::query()
                ->where('assessment_schedule_id', $schedule->id)
                ->where('document_type', $docType->value)
                ->orderByDesc('version')
                ->orderByDesc('id')
                ->get();

            $record = $records->first(fn (PhysicalDocumentRecord $r) => $r->isFinal()) ?? $records->first();

            if (! $record) {
                if ($required) {
                    $warnings[] = 'Dokumen wajib belum dibuat: '.$docType->label().'.';
                }
                continue;
            }

            $isFinal = $record->isFinal() && $record->status !== DocumentStatus::Cancelled->value;
            $warning = null;
            if (! $isFinal) {
                $warning = 'Dokumen belum final/Disetujui (status: '.$record->statusLabel().') sehingga tidak dimasukkan ke paket final.';
                if ($required) {
                    $warnings[] = 'Dokumen wajib belum final: '.$docType->label().' ('.$record->statusLabel().').';
                }
            }

            $item = $package->items()->create([
                'physical_document_record_id' => $record->id,
                'document_type' => $docType->value,
                'title' => $record->title ?: $docType->label(),
                'sort_order' => $sort++,
                'include' => $isFinal,
                'document_status' => $record->status,
                'document_number' => $record->document_number,
                'version' => $record->version,
                'warning' => $warning,
                'snapshot' => $isFinal ? $this->snapshotRecord($record) : null,
            ]);
            unset($item);
        }

        $package->warnings = array_values(array_unique($warnings));
        $package->snapshot = $this->packageSnapshot($package);
        $package->save();

        return $package->refresh()->load('items');
    }

    /**
     * @param  array<int, array<string, mixed>>  $items  keyed by item id or list with id
     */
    public function updateItems(PhysicalReportPackage $package, array $items, User $actor, ?Request $request = null): PhysicalReportPackage
    {
        $this->assertDraft($package);

        return DB::transaction(function () use ($package, $items, $actor, $request): PhysicalReportPackage {
            $old = $package->items->map->only(['id', 'include', 'sort_order', 'title'])->all();

            foreach ($items as $itemId => $data) {
                $data = (array) $data;
                $id = (int) ($data['id'] ?? $itemId);
                /** @var PhysicalReportPackageItem|null $item */
                $item = $package->items()->whereKey($id)->first();
                if (! $item) {
                    continue;
                }

                $include = (bool) ($data['include'] ?? false);
                $record = $item->physical_document_record_id ? PhysicalDocumentRecord::query()->find($item->physical_document_record_id) : null;
                $warning = null;

                if ($include) {
                    if (! $record) {
                        $include = false;
                        $warning = 'Dokumen sumber tidak ditemukan; dikeluarkan dari paket.';
                    } elseif (! $record->isFinal() || $record->status === DocumentStatus::Cancelled->value) {
                        $include = false;
                        $warning = 'Dokumen belum final ('.$record->statusLabel().'); draft/tidak disetujui tidak boleh masuk paket final.';
                    } else {
                        $item->snapshot = $this->snapshotRecord($record);
                        $item->document_status = $record->status;
                        $item->document_number = $record->document_number;
                        $item->version = $record->version;
                        $item->title = $record->title ?: $item->title;
                    }
                } else {
                    $item->snapshot = null;
                    if ($record) {
                        $item->document_status = $record->status;
                        $item->document_number = $record->document_number;
                        $item->version = $record->version;
                    }
                }

                $item->include = $include;
                $item->warning = $warning;
                if (! empty($data['title'])) {
                    $item->title = trim((string) $data['title']);
                }
                if (isset($data['sort_order'])) {
                    $item->sort_order = max(1, (int) $data['sort_order']);
                }
                $item->save();
            }

            $package->load('items')->setRelation('items', $package->items()->get());
            $package->warnings = $this->calculateWarnings($package);
            $package->snapshot = $this->packageSnapshot($package);
            $package->save();

            $this->audit->record($actor, 'physical_admin.package_updated', $package, ['items' => $old], ['items' => $package->items->map->only(['id', 'include', 'sort_order', 'title', 'warning'])->all()], 'Memperbarui pilihan/urutan dokumen paket laporan fisik.', $request);

            return $package->refresh()->load('items');
        });
    }

    public function regeneratePreviewPdf(PhysicalReportPackage $package, User $actor, ?Request $request = null): PhysicalReportPackage
    {
        $this->assertDraft($package);
        $this->ensureSnapshotsFresh($package);
        $response = $this->printer->packagePdf($package, 'preview-'.$package->id.'.pdf');
        $binary = $response->getContent();
        $path = $this->storePackageFile($package, $binary);
        $package->fill([
            'file_path' => $path,
            'original_name' => basename($path),
            'mime_type' => 'application/pdf',
            'file_size' => strlen((string) $binary),
            'checksum' => hash('sha256', (string) $binary),
            'generated_at' => now(),
        ])->save();
        $this->audit->recordEvent($actor, 'physical_admin.package_pdf_generated', $package->getMorphClass(), $package->id, null, ['file' => $path], 'Menghasilkan pratinjau PDF paket laporan fisik.', $request);

        return $package->refresh();
    }

    public function finalize(PhysicalReportPackage $package, User $actor, ?Request $request = null): PhysicalReportPackage
    {
        $this->assertDraft($package);
        $package->load(['items', 'schedule']);

        $included = $package->items->where('include', true)->values();
        $warnings = $this->calculateWarnings($package);

        $blocking = [];
        foreach ($package->items as $item) {
            if (! $item->include) {
                continue;
            }
            $record = $item->physical_document_record_id ? PhysicalDocumentRecord::query()->find($item->physical_document_record_id) : null;
            if (! $record || ! $record->isFinal() || $record->status === DocumentStatus::Cancelled->value) {
                $blocking[] = 'Item '.$item->title.' belum final/dibatalkan.';
            }
        }

        $type = PackageType::tryFrom((string) $package->package_type) ?? PackageType::AdministrasiKegiatan;
        foreach ($type->requiredDocuments() as $definition) {
            if (! $definition['required']) {
                continue;
            }
            $docType = $definition['type'];
            $hasFinalIncluded = $package->items->contains(fn (PhysicalReportPackageItem $item) => $item->include && $item->document_type === $docType->value);
            if (! $hasFinalIncluded) {
                $blocking[] = 'Dokumen wajib belum final/tersedia: '.$docType->label().'.';
            }
        }

        if ($included->isEmpty()) {
            $blocking[] = 'Paket harus memiliki minimal satu dokumen final yang disertakan.';
        }

        if ($blocking !== []) {
            $package->warnings = array_values(array_unique([...$warnings, ...$blocking]));
            $package->save();
            throw ValidationException::withMessages(['package' => array_values(array_unique($blocking))]);
        }

        // Pastikan snapshot setiap item yang disertakan adalah versi final terbaru.
        foreach ($package->items as $item) {
            if (! $item->include) {
                continue;
            }
            $record = PhysicalDocumentRecord::query()->findOrFail($item->physical_document_record_id);
            $item->snapshot = $this->snapshotRecord($record);
            $item->document_status = $record->status;
            $item->document_number = $record->document_number;
            $item->version = $record->version;
            $item->warning = null;
            $item->save();
        }

        $package->refresh()->load(['items', 'schedule']);
        $package->package_number ??= $this->numbers->generate('paket_laporan', $actor, null, $request);
        $response = $this->printer->packagePdf($package, 'paket-'.$package->id.'.pdf');
        $binary = (string) $response->getContent();
        $path = $this->storePackageFile($package, $binary);

        $package->fill([
            'status' => 'final',
            'warnings' => $warnings,
            'file_path' => $path,
            'original_name' => preg_replace('/[^A-Za-z0-9._-]+/', '-', $package->package_number ?: 'paket').'.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => strlen($binary),
            'checksum' => hash('sha256', $binary),
            'generated_at' => now(),
            'finalized_at' => now(),
            'finalized_by' => $actor->getKey(),
            'snapshot' => $this->packageSnapshot($package),
        ])->save();

        $this->audit->recordEvent($actor, 'physical_admin.package_finalized', $package->getMorphClass(), $package->id, null, [
            'user_id' => $actor->id,
            'role' => $actor->preferredRole()?->value,
            'tuk_id' => $package->tuk_id,
            'schedule_id' => $package->assessment_schedule_id,
            'package_number' => $package->package_number,
            'file' => $path,
        ], 'Memfinalisasi paket laporan fisik dan arsip PDF privat.', $request);

        return $package->refresh()->load('items');
    }

    public function archive(PhysicalReportPackage $package, User $actor, ?Request $request = null): PhysicalReportPackage
    {
        if (! $package->isFinal()) {
            throw ValidationException::withMessages(['package' => 'Hanya paket final yang dapat diarsipkan.']);
        }
        if ($package->status !== 'archived') {
            $package->fill(['status' => 'archived', 'archived_at' => now()])->save();
            $this->audit->recordEvent($actor, 'physical_admin.package_archived', $package->getMorphClass(), $package->id, null, ['package_number' => $package->package_number], 'Mengarsipkan paket laporan fisik.', $request);
        }

        return $package->refresh();
    }

    /** @return array<string, mixed> */
    public function snapshotRecord(PhysicalDocumentRecord $record): array
    {
        $record->loadMissing('signatories');

        return [
            'document_id' => $record->id,
            'document_type' => $record->document_type,
            'document_number' => $record->document_number,
            'version' => $record->version,
            'status' => $record->status,
            'title' => $record->title,
            'snapshot_hash' => $record->snapshot_hash,
            'content' => $record->content,
            'signatories' => $record->signatories->map->only(['role_label', 'position', 'name', 'organization', 'authorization_note', 'approved_at'])->all(),
            'captured_at' => now()->toIso8601String(),
        ];
    }

    private function ensureSnapshotsFresh(PhysicalReportPackage $package): void
    {
        foreach ($package->items as $item) {
            if (! $item->include || ! $item->snapshot) {
                continue;
            }
            $record = $item->physical_document_record_id ? PhysicalDocumentRecord::query()->find($item->physical_document_record_id) : null;
            if ($record && $record->isFinal()) {
                $record->loadMissing('signatories');
                $item->snapshot = $this->snapshotRecord($record);
                $item->document_status = $record->status;
                $item->document_number = $record->document_number;
                $item->version = $record->version;
                $item->save();
            }
        }
        $package->load('items');
    }

    /** @return list<string> */
    private function calculateWarnings(PhysicalReportPackage $package): array
    {
        $warnings = [];
        $type = PackageType::tryFrom((string) $package->package_type) ?? PackageType::AdministrasiKegiatan;

        foreach ($type->requiredDocuments() as $definition) {
            if (! $definition['required']) {
                continue;
            }
            $docType = $definition['type'];
            $existsFinal = $package->items->contains(fn (PhysicalReportPackageItem $item) => $item->include && $item->document_type === $docType->value && in_array($item->document_status, DocumentStatus::finalValues(), true));
            if (! $existsFinal) {
                $warnings[] = 'Dokumen wajib belum final: '.$docType->label().'.';
            }
        }

        foreach ($package->items as $item) {
            if ($item->warning) {
                $warnings[] = $item->warning;
            }
        }

        return array_values(array_unique($warnings));
    }

    /** @return array<string, mixed> */
    private function packageSnapshot(PhysicalReportPackage $package): array
    {
        $package->loadMissing('items');

        return [
            'package_type' => $package->package_type,
            'title' => $package->title,
            'schedule_id' => $package->assessment_schedule_id,
            'items' => $package->items->map(fn (PhysicalReportPackageItem $item): array => [
                'id' => $item->id,
                'document_record_id' => $item->physical_document_record_id,
                'document_type' => $item->document_type,
                'title' => $item->title,
                'include' => (bool) $item->include,
                'sort_order' => $item->sort_order,
                'document_status' => $item->document_status,
                'document_number' => $item->document_number,
                'version' => $item->version,
                'warning' => $item->warning,
            ])->all(),
            'warnings' => $package->warnings ?? [],
            'generated_at' => now()->toIso8601String(),
        ];
    }

    private function storePackageFile(PhysicalReportPackage $package, string $binary): string
    {
        $disk = (string) config('sim_serti.physical_admin.storage_disk', 'local');
        $root = trim((string) config('sim_serti.physical_admin.storage_root', 'physical-documents'), '/');
        $path = $root.'/packages/'.$package->assessment_schedule_id.'/'.$package->id.'-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4)).'.pdf';
        Storage::disk($disk)->put($path, $binary);

        return $path;
    }

    private function assertDraft(PhysicalReportPackage $package): void
    {
        if ($package->isFinal()) {
            throw ValidationException::withMessages(['package' => 'Paket laporan yang sudah final tidak dapat diubah.']);
        }
    }
}
