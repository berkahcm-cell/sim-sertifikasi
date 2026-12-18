<?php

namespace App\Modules\Applicants\Services;

use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\ApplicantManagement\Models\Applicant;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ApplicantDocumentService
{
    public function __construct(private readonly AuditLogService $audit) {}

    /** @return array<string, string> */
    public function types(): array
    {
        return (array) config('sim_serti.applicant_document_types', []);
    }

    public function maxKb(string $type): int
    {
        if ($type === 'pas_foto') {
            return (int) config('sim_serti.applicant_photo_max_kb', 2048);
        }

        return (int) config('sim_serti.applicant_document_max_kb', 5120);
    }

    /** @return list<string> */
    public function allowedExtensions(): array
    {
        return array_values(array_filter(array_map(
            static fn (string $value): string => strtolower(trim($value)),
            explode(',', (string) config('sim_serti.applicant_document_mimes', 'pdf,jpg,jpeg,png,doc,docx')),
        )));
    }

    public function store(
        Applicant $applicant,
        UploadedFile $file,
        string $type,
        ?string $notes,
        User $actor,
        Request $request,
    ): FileAttachment {
        $types = $this->types();

        if (! array_key_exists($type, $types)) {
            throw ValidationException::withMessages(['type' => 'Jenis dokumen tidak dikenal.']);
        }

        $maxBytes = $this->maxKb($type) * 1024;
        $size = (int) $file->getSize();

        if ($size <= 0 || $size > $maxBytes) {
            throw ValidationException::withMessages([
                'file' => 'Ukuran berkas maksimal '.$this->maxKb($type).' KB.',
            ]);
        }

        $extension = strtolower((string) $file->getClientOriginalExtension());
        $allowed = $this->allowedExtensions();

        if (! in_array($extension, $allowed, true)) {
            throw ValidationException::withMessages([
                'file' => 'Tipe berkas tidak diizinkan. Gunakan: '.implode(', ', $allowed).'.',
            ]);
        }

        $mime = (string) ($file->getMimeType() ?: 'application/octet-stream');

        if (str_contains($mime, 'php') || str_contains($mime, 'html') || str_contains($mime, 'svg') || str_contains($mime, 'javascript')) {
            throw ValidationException::withMessages(['file' => 'MIME berkas tidak diizinkan.']);
        }

        $originalName = $this->sanitizeFilename($file->getClientOriginalName());
        $disk = 'local';
        $directory = 'applicants/'.$applicant->getKey().'/documents';
        $storedName = Str::uuid()->toString().'.'.$extension;
        $path = $file->storeAs($directory, $storedName, $disk);
        $checksum = hash_file('sha256', $file->getRealPath());

        $previous = $applicant->documents()
            ->where('category', $type)
            ->get();

        $nextVersion = 1;

        foreach ($previous as $old) {
            $meta = (array) ($old->metadata ?? []);
            $nextVersion = max($nextVersion, ((int) ($meta['version'] ?? 1)) + 1);
        }

        $document = $applicant->documents()->create([
            'category' => $type,
            'disk' => $disk,
            'path' => $path,
            'original_name' => $originalName,
            'mime_type' => $mime,
            'size' => $size,
            'checksum' => $checksum,
            'is_private' => true,
            'uploaded_by' => $actor->getKey(),
            'metadata' => [
                'version' => $nextVersion,
                'is_current' => true,
                'verification_status' => 'pending',
                'verification_notes' => null,
                'verified_by' => null,
                'verified_at' => null,
                'notes' => $notes,
            ],
        ]);

        foreach ($previous as $old) {
            $meta = (array) ($old->metadata ?? []);
            $meta['is_current'] = false;
            $meta['superseded_by'] = $document->getKey();
            $meta['superseded_at'] = now()->toIso8601String();
            $old->forceFill(['metadata' => $meta])->save();
        }

        if ($type === 'pas_foto') {
            $applicant->forceFill(['photo_path' => $path])->saveQuietly();
        }

        $this->audit->record(
            $actor,
            'applicant.document_uploaded',
            $applicant,
            null,
            [
                'document_id' => $document->getKey(),
                'type' => $type,
                'version' => $nextVersion,
                'original_name' => $originalName,
                'size' => $size,
                'mime_type' => $mime,
            ],
            "Dokumen {$types[$type]} ({$originalName}) diunggah ke penyimpanan privat.",
            $request,
        );

        return $document;
    }

    public function archive(Applicant $applicant, FileAttachment $document, User $actor, Request $request): FileAttachment
    {
        $meta = (array) ($document->metadata ?? []);
        $meta['is_current'] = false;
        $meta['archived_at'] = now()->toIso8601String();
        $meta['archived_by'] = $actor->getKey();
        $document->forceFill(['metadata' => $meta])->save();

        $this->audit->record(
            $actor,
            'applicant.document_archived',
            $applicant,
            ['document_id' => $document->getKey(), 'original_name' => $document->original_name],
            ['document_id' => $document->getKey(), 'archived' => true],
            "Dokumen {$document->original_name} diarsipkan; versi lama tetap disimpan.",
            $request,
        );

        return $document;
    }

    public function verify(Applicant $applicant, FileAttachment $document, string $status, ?string $notes, User $actor, Request $request): FileAttachment
    {
        if (! in_array($status, ['pending', 'verified', 'rejected'], true)) {
            throw ValidationException::withMessages(['verification_status' => 'Status verifikasi dokumen tidak dikenal.']);
        }

        $meta = (array) ($document->metadata ?? []);
        $old = $meta['verification_status'] ?? 'pending';
        $meta['verification_status'] = $status;
        $meta['verification_notes'] = $notes;
        $meta['verified_by'] = $actor->getKey();
        $meta['verified_at'] = now()->toIso8601String();
        $document->forceFill(['metadata' => $meta])->save();

        $this->audit->record(
            $actor,
            'applicant.document_verified',
            $applicant,
            ['document_id' => $document->getKey(), 'verification_status' => $old],
            ['document_id' => $document->getKey(), 'verification_status' => $status, 'notes' => $notes],
            "Dokumen {$document->original_name} diverifikasi sebagai {$status}.",
            $request,
        );

        return $document;
    }

    public function recordDownload(Applicant $applicant, FileAttachment $document, User $actor, Request $request): void
    {
        $this->audit->record(
            $actor,
            'applicant.document_downloaded',
            $applicant,
            null,
            [
                'document_id' => $document->getKey(),
                'type' => $document->category,
                'original_name' => $document->original_name,
            ],
            "Dokumen {$document->original_name} diunduh dari penyimpanan privat.",
            $request,
        );
    }

    private function sanitizeFilename(string $name): string
    {
        $name = str_replace('\\', '/', $name);
        $name = basename($name);
        $name = preg_replace('/[\x00-\x1F\x7F]+/', '', $name) ?? $name;
        $name = trim($name);

        if ($name === '' || $name === '.' || $name === '..') {
            $name = 'dokumen';
        }

        return Str::limit($name, 240, '');
    }
}
