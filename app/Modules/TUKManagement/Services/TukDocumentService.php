<?php

namespace App\Modules\TUKManagement\Services;

use App\Enums\DocumentStatus;
use App\Enums\TukDocumentType;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\TUKManagement\Models\Tuk;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class TukDocumentService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function store(
        Tuk $tuk,
        UploadedFile $file,
        TukDocumentType $type,
        ?string $notes,
        User $actor,
        Request $request,
    ): FileAttachment {
        $disk = 'local';
        $directory = "tuks/{$tuk->getKey()}/documents";
        $path = $file->store($directory, $disk);

        $document = $tuk->documents()->create([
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
            'tuk.document_uploaded',
            $tuk,
            null,
            [
                'document_id' => $document->getKey(),
                'type' => $type->value,
                'original_name' => $document->original_name,
                'size' => $document->size,
            ],
            "Dokumen {$type->label()} diunggah untuk TUK {$tuk->name}.",
            $request,
        );

        return $document;
    }

    public function verify(
        Tuk $tuk,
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
            'tuk.document_verified',
            $tuk,
            ['document_id' => $document->getKey(), 'verification_status' => $oldStatus],
            ['document_id' => $document->getKey(), 'verification_status' => $status->value, 'notes' => $notes],
            "Dokumen {$document->original_name} diverifikasi sebagai {$status->label()}.",
            $request,
        );

        return $document;
    }

    public function delete(Tuk $tuk, FileAttachment $document, User $actor, Request $request): void
    {
        $snapshot = [
            'document_id' => $document->getKey(),
            'type' => $document->category,
            'original_name' => $document->original_name,
        ];

        DB::transaction(function () use ($tuk, $document, $actor, $request, $snapshot): void {
            if ($document->disk === 'local' && $document->path !== '') {
                Storage::disk('local')->delete($document->path);
            }

            $document->delete();

            $this->audit->record(
                $actor,
                'tuk.document_deleted',
                $tuk,
                $snapshot,
                null,
                "Dokumen {$snapshot['original_name']} dihapus dari TUK {$tuk->name}.",
                $request,
            );
        });
    }
}
