<?php

namespace App\Modules\PartnerManagement\Services;

use App\Enums\DocumentStatus;
use App\Enums\MitraDocumentType;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\PartnerManagement\Models\Mitra;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class MitraDocumentService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function store(
        Mitra $mitra,
        UploadedFile $file,
        MitraDocumentType $type,
        ?string $notes,
        User $actor,
        Request $request,
    ): FileAttachment {
        $disk = 'local';
        $directory = "mitras/{$mitra->getKey()}/documents";
        $path = $file->store($directory, $disk);

        $document = $mitra->documents()->create([
            'category' => $type->value,
            'disk' => $disk,
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
            'size' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
            'is_private' => true,
            'uploaded_by' => $actor->getKey(),
            'metadata' => [
                'verification_status' => DocumentStatus::Pending->value,
                'verification_notes' => null,
                'verified_by' => null,
                'verified_at' => null,
                'notes' => $notes,
            ],
        ]);

        $this->audit->record(
            $actor,
            'mitra.document_uploaded',
            $mitra,
            null,
            [
                'document_id' => $document->getKey(),
                'type' => $type->value,
                'original_name' => $document->original_name,
                'size' => $document->size,
            ],
            "Dokumen {$type->label()} diunggah untuk mitra {$mitra->name}.",
            $request,
        );

        return $document;
    }

    public function verify(
        Mitra $mitra,
        FileAttachment $document,
        DocumentStatus $status,
        ?string $notes,
        User $actor,
        Request $request,
    ): FileAttachment {
        $metadata = $document->metadata ?? [];
        $oldStatus = $metadata['verification_status'] ?? DocumentStatus::Pending->value;

        $metadata['verification_status'] = $status->value;
        $metadata['verification_notes'] = $notes;
        $metadata['verified_by'] = $actor->getKey();
        $metadata['verified_at'] = now()->toIso8601String();

        $document->forceFill(['metadata' => $metadata])->save();

        $this->audit->record(
            $actor,
            'mitra.document_verified',
            $mitra,
            ['document_id' => $document->getKey(), 'verification_status' => $oldStatus],
            ['document_id' => $document->getKey(), 'verification_status' => $status->value, 'notes' => $notes],
            "Dokumen {$document->original_name} diverifikasi sebagai {$status->label()}.",
            $request,
        );

        return $document;
    }

    public function delete(Mitra $mitra, FileAttachment $document, User $actor, Request $request): void
    {
        $snapshot = [
            'document_id' => $document->getKey(),
            'type' => $document->category,
            'original_name' => $document->original_name,
        ];

        DB::transaction(function () use ($mitra, $document, $actor, $request, $snapshot): void {
            if ($document->disk === 'local' && $document->path !== '') {
                Storage::disk('local')->delete($document->path);
            }

            $document->delete();

            $this->audit->record(
                $actor,
                'mitra.document_deleted',
                $mitra,
                $snapshot,
                null,
                "Dokumen {$snapshot['original_name']} dihapus dari mitra {$mitra->name}.",
                $request,
            );
        });
    }
}
