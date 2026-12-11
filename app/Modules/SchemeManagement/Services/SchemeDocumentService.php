<?php

namespace App\Modules\SchemeManagement\Services;

use App\Enums\SchemeDocumentType;
use App\Models\FileAttachment;
use App\Models\User;
use App\Modules\SchemeManagement\Models\Scheme;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SchemeDocumentService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function store(
        Scheme $scheme,
        UploadedFile $file,
        SchemeDocumentType $type,
        ?string $notes,
        User $actor,
        Request $request,
        ?FileAttachment $replaces = null,
    ): FileAttachment {
        return DB::transaction(function () use ($scheme, $file, $type, $notes, $actor, $request, $replaces): FileAttachment {
            $disk = 'local';
            $directory = "schemes/{$scheme->getKey()}/documents";
            $path = $file->store($directory, $disk);

            $document = $scheme->documents()->create([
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
                    'notes' => $notes,
                    'replaces_document_id' => $replaces?->getKey(),
                ],
            ]);

            $oldValues = null;
            $action = 'scheme.document_uploaded';
            $summary = "Dokumen {$type->label()} diunggah untuk skema {$scheme->name}.";

            if ($replaces) {
                $oldValues = [
                    'document_id' => $replaces->getKey(),
                    'type' => $replaces->category,
                    'original_name' => $replaces->original_name,
                ];
                $action = 'scheme.document_replaced';
                $summary = "Dokumen {$replaces->original_name} diganti dengan {$document->original_name} pada skema {$scheme->name}.";

                $this->deleteFile($replaces);
            }

            $this->audit->record(
                $actor,
                $action,
                $scheme,
                $oldValues,
                [
                    'document_id' => $document->getKey(),
                    'type' => $type->value,
                    'original_name' => $document->original_name,
                    'size' => $document->size,
                ],
                $summary,
                $request,
            );

            return $document;
        });
    }

    public function delete(Scheme $scheme, FileAttachment $document, User $actor, Request $request): void
    {
        $snapshot = [
            'document_id' => $document->getKey(),
            'type' => $document->category,
            'original_name' => $document->original_name,
        ];

        DB::transaction(function () use ($scheme, $document, $actor, $request, $snapshot): void {
            $this->deleteFile($document);

            $this->audit->record(
                $actor,
                'scheme.document_deleted',
                $scheme,
                $snapshot,
                null,
                "Dokumen {$snapshot['original_name']} dihapus dari skema {$scheme->name}.",
                $request,
            );
        });
    }

    private function deleteFile(FileAttachment $document): void
    {
        if ($document->disk === 'local' && $document->path !== '') {
            Storage::disk('local')->delete($document->path);
        }

        $document->delete();
    }
}
