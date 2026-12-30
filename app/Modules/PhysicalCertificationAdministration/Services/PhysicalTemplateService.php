<?php

namespace App\Modules\PhysicalCertificationAdministration\Services;

use App\Models\User;
use App\Modules\PhysicalCertificationAdministration\Models\PhysicalDocumentTemplate;
use App\Modules\PhysicalCertificationAdministration\Support\TemplateKind;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class PhysicalTemplateService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $actor, array $data, ?UploadedFile $file = null, ?Request $request = null): PhysicalDocumentTemplate
    {
        $kind = (string) ($data['kind'] ?? TemplateKind::InternalLsp->value);
        if (! array_key_exists($kind, TemplateKind::options())) {
            throw ValidationException::withMessages(['kind' => 'Jenis template tidak dikenal.']);
        }
        if ($kind === TemplateKind::OfficialBnsp->value && blank($data['source_reference'] ?? null)) {
            throw ValidationException::withMessages(['source_reference' => 'Template resmi BNSP wajib mencantumkan referensi sumber resmi.']);
        }

        return DB::transaction(function () use ($actor, $data, $file, $kind, $request): PhysicalDocumentTemplate {
            $fileData = $this->storeFile($file);
            $template = PhysicalDocumentTemplate::create([
                'category' => (string) $data['category'],
                'name' => trim((string) $data['name']),
                'code' => strtoupper(trim((string) $data['code'])),
                'document_type' => ($data['document_type'] ?? null) ?: null,
                'version' => trim((string) ($data['version'] ?? '1.0')),
                'effective_date' => ($data['effective_date'] ?? null) ?: null,
                'is_active' => (bool) ($data['is_active'] ?? true),
                'source_reference' => trim((string) ($data['source_reference'] ?? '')) ?: null,
                'kind' => $kind,
                'is_locked' => $kind === TemplateKind::OfficialBnsp->value,
                'change_history' => [[
                    'version' => trim((string) ($data['version'] ?? '1.0')),
                    'note' => 'Template dibuat.',
                    'by' => $actor->name,
                    'at' => now()->toIso8601String(),
                ]],
                ...$fileData,
                'created_by' => $actor->getKey(),
            ]);

            $this->audit->record($actor, 'physical_admin.template_created', $template, null, $template->only(['code', 'name', 'category', 'kind', 'version', 'source_reference', 'file_path']), 'Membuat template dokumen fisik.', $request);

            return $template->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PhysicalDocumentTemplate $template, User $actor, array $data, ?UploadedFile $file = null, ?Request $request = null): PhysicalDocumentTemplate
    {
        if ($template->isOfficial() || $template->is_locked) {
            throw ValidationException::withMessages(['template' => 'Template resmi BNSP terkunci dan tidak boleh diubah; buat versi/entri baru dengan referensi sumber.']);
        }

        return DB::transaction(function () use ($template, $actor, $data, $file, $request): PhysicalDocumentTemplate {
            $old = $template->only(['name', 'category', 'document_type', 'version', 'effective_date', 'is_active', 'source_reference', 'file_path']);
            $fileData = $this->storeFile($file);

            if ($template->kind === TemplateKind::OfficialBnsp->value && blank($data['source_reference'] ?? $template->source_reference)) {
                throw ValidationException::withMessages(['source_reference' => 'Template resmi BNSP wajib memiliki referensi sumber.']);
            }

            $history = $template->change_history ?? [];
            $newVersion = trim((string) ($data['version'] ?? $template->version));
            $history[] = [
                'version' => $newVersion,
                'note' => trim((string) ($data['change_note'] ?? 'Template diperbarui.')) ?: 'Template diperbarui.',
                'by' => $actor->name,
                'at' => now()->toIso8601String(),
            ];

            $template->fill([
                'category' => (string) ($data['category'] ?? $template->category),
                'name' => trim((string) ($data['name'] ?? $template->name)),
                'document_type' => ($data['document_type'] ?? $template->document_type) ?: null,
                'version' => $newVersion,
                'effective_date' => ($data['effective_date'] ?? $template->effective_date) ?: null,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $template->is_active,
                'source_reference' => trim((string) ($data['source_reference'] ?? $template->source_reference)) ?: null,
                'change_history' => $history,
                ...$fileData,
            ])->save();

            $this->audit->record($actor, 'physical_admin.template_updated', $template, $old, $template->only(['name', 'category', 'document_type', 'version', 'effective_date', 'is_active', 'source_reference', 'file_path']), 'Memperbarui template dokumen fisik.', $request);

            return $template->refresh();
        });
    }

    public function review(PhysicalDocumentTemplate $template, User $actor, ?Request $request = null): PhysicalDocumentTemplate
    {
        if ($template->isOfficial()) {
            throw ValidationException::withMessages(['template' => 'Template resmi BNSP tidak dapat ditandai terverifikasi tanpa sumber resmi yang sah.']);
        }
        $template->fill(['reviewed_by' => $actor->getKey(), 'approved_at' => now()])->save();
        $this->audit->record($actor, 'physical_admin.template_reviewed', $template, null, $template->only(['code', 'version', 'reviewed_by', 'approved_at']), 'Meninjau template internal.', $request);

        return $template->refresh();
    }

    public function delete(PhysicalDocumentTemplate $template): void
    {
        if ($template->isOfficial() || $template->is_locked) {
            throw ValidationException::withMessages(['template' => 'Template resmi BNSP tidak dapat dihapus.']);
        }
        throw ValidationException::withMessages(['template' => 'Template tidak dihapus permanen; nonaktifkan agar riwayat tetap terjaga.']);
    }

    /** @return array<string, mixed> */
    private function storeFile(?UploadedFile $file): array
    {
        if (! $file) {
            return [];
        }

        $disk = (string) config('sim_serti.physical_admin.storage_disk', 'local');
        $root = trim((string) config('sim_serti.physical_admin.storage_root', 'physical-documents'), '/');
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'bin');
        $path = $file->storeAs($root.'/templates', now()->format('YmdHis').'-'.bin2hex(random_bytes(6)).'.'.$extension, $disk);
        $binary = Storage::disk($disk)->get($path);

        return [
            'file_path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => strlen((string) $binary),
            'checksum' => hash('sha256', (string) $binary),
        ];
    }
}
