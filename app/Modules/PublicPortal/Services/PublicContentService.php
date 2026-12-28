<?php

namespace App\Modules\PublicPortal\Services;

use App\Models\AuditLog;
use App\Models\User;
use App\Modules\PublicPortal\Enums\PublicationStatus;
use App\Modules\PublicPortal\Models\PublicAnnouncement;
use App\Modules\PublicPortal\Models\PublicBanner;
use App\Modules\PublicPortal\Models\PublicFaq;
use App\Modules\PublicPortal\Models\PublicGuide;
use App\Modules\PublicPortal\Models\PublicPublicationHistory;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pengelolaan konten portal publik (panduan, FAQ, pengumuman, banner) beserta
 * sanitasi HTML, jadwal publikasi, riwayat publikasi, dan audit log.
 */
class PublicContentService
{
    public function __construct(
        private readonly HtmlSanitizer $sanitizer,
        private readonly AuditLogService $audit,
    ) {}

    /** @param array<string, mixed> $data */
    public function saveGuide(?PublicGuide $guide, array $data, User $actor, Request $request): PublicGuide
    {
        $guide ??= new PublicGuide;
        $old = $guide->exists ? $guide->only(['title', 'slug', 'status', 'published_at']) : null;
        $pdfPath = $guide->pdf_path;

        if (($data['pdf_file'] ?? null) instanceof UploadedFile) {
            if ($guide->pdf_path && Storage::disk('local')->exists($guide->pdf_path)) {
                Storage::disk('local')->delete($guide->pdf_path);
            }
            $pdfPath = $data['pdf_file']->store('public-portal/guides', 'local');
        }

        $guide->fill([
            'title' => trim((string) $data['title']),
            'slug' => $this->uniqueSlug(PublicGuide::class, (string) ($data['slug'] ?? '') ?: (string) $data['title'], $guide->getKey()),
            'category' => $this->nullable($data['category'] ?? null),
            'summary' => $this->nullable($data['summary'] ?? null),
            'content' => $this->sanitizer->clean($data['content'] ?? ''),
            'video_url' => $this->nullable($data['video_url'] ?? null),
            'pdf_path' => $pdfPath,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'updated_by' => $actor->getKey(),
        ]);
        $this->applyPublicationFields($guide, $data);

        if (! $guide->exists) {
            $guide->created_by = $actor->getKey();
        }

        $guide->save();
        $this->afterContentSave($guide, 'guide', $old, $actor, $request, 'panduan');

        return $guide->refresh();
    }

    /** @param array<string, mixed> $data */
    public function saveFaq(?PublicFaq $faq, array $data, User $actor, Request $request): PublicFaq
    {
        $faq ??= new PublicFaq;
        $old = $faq->exists ? $faq->only(['question', 'status', 'published_at']) : null;

        $faq->fill([
            'question' => trim((string) $data['question']),
            'answer' => trim((string) $data['answer']),
            'category' => $this->nullable($data['category'] ?? null),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'updated_by' => $actor->getKey(),
        ]);
        $this->applyPublicationFields($faq, $data);

        if (! $faq->exists) {
            $faq->created_by = $actor->getKey();
        }

        $faq->save();
        $this->afterContentSave($faq, 'faq', $old, $actor, $request, 'FAQ');

        return $faq->refresh();
    }

    /** @param array<string, mixed> $data */
    public function saveAnnouncement(?PublicAnnouncement $announcement, array $data, User $actor, Request $request): PublicAnnouncement
    {
        $announcement ??= new PublicAnnouncement;
        $old = $announcement->exists ? $announcement->only(['title', 'slug', 'status', 'published_at']) : null;

        $announcement->fill([
            'title' => trim((string) $data['title']),
            'slug' => $this->uniqueSlug(PublicAnnouncement::class, (string) ($data['slug'] ?? '') ?: (string) $data['title'], $announcement->getKey()),
            'excerpt' => $this->nullable($data['excerpt'] ?? null),
            'body' => $this->sanitizer->clean($data['body'] ?? ''),
            'is_featured' => (bool) ($data['is_featured'] ?? false),
            'expires_at' => ! empty($data['expires_at']) ? Carbon::parse((string) $data['expires_at'], 'Asia/Jakarta') : null,
            'updated_by' => $actor->getKey(),
        ]);
        $this->applyPublicationFields($announcement, $data);

        if (! $announcement->exists) {
            $announcement->created_by = $actor->getKey();
        }

        $announcement->save();
        $this->afterContentSave($announcement, 'announcement', $old, $actor, $request, 'pengumuman');

        return $announcement->refresh();
    }

    /** @param array<string, mixed> $data */
    public function saveBanner(?PublicBanner $banner, array $data, User $actor, Request $request): PublicBanner
    {
        $banner ??= new PublicBanner;
        $old = $banner->exists ? $banner->only(['title', 'status', 'published_at']) : null;

        $banner->fill([
            'title' => trim((string) $data['title']),
            'subtitle' => $this->nullable($data['subtitle'] ?? null),
            'description' => $this->nullable($data['description'] ?? null),
            'image_path' => $this->nullable($data['image_path'] ?? null) ?? $banner->image_path,
            'cta_label' => $this->nullable($data['cta_label'] ?? null),
            'cta_url' => $this->nullable($data['cta_url'] ?? null),
            'background_color' => $this->nullable($data['background_color'] ?? null),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'starts_at' => ! empty($data['starts_at']) ? Carbon::parse((string) $data['starts_at'], 'Asia/Jakarta') : null,
            'ends_at' => ! empty($data['ends_at']) ? Carbon::parse((string) $data['ends_at'], 'Asia/Jakarta') : null,
            'updated_by' => $actor->getKey(),
        ]);
        $this->applyPublicationFields($banner, $data);

        if (! $banner->exists) {
            $banner->created_by = $actor->getKey();
        }

        $banner->save();
        $this->afterContentSave($banner, 'banner', $old, $actor, $request, 'banner');

        return $banner->refresh();
    }

    public function publish(Model $content, string $type, User $actor, Request $request): Model
    {
        $oldStatus = (string) $content->getAttribute('status');

        $content->forceFill([
            'status' => PublicationStatus::Published->value,
            'published_at' => now('Asia/Jakarta'),
            'updated_by' => $actor->getKey(),
        ])->save();

        $this->logPublication($content, $type, 'published', $oldStatus, PublicationStatus::Published->value, 'Konten dipublikasikan.', $actor, $request);
        $this->audit->record($actor, 'public_portal.'.$type.'.published', $content, ['status' => $oldStatus], ['status' => PublicationStatus::Published->value], 'Mempublikasikan konten portal publik.', $request);

        return $content->refresh();
    }

    public function unpublish(Model $content, string $type, User $actor, Request $request): Model
    {
        $oldStatus = (string) $content->getAttribute('status');

        $content->forceFill([
            'status' => PublicationStatus::Unpublished->value,
            'updated_by' => $actor->getKey(),
        ])->save();

        $this->logPublication($content, $type, 'unpublished', $oldStatus, PublicationStatus::Unpublished->value, 'Konten ditarik dari publikasi.', $actor, $request);
        $this->audit->record($actor, 'public_portal.'.$type.'.unpublished', $content, ['status' => $oldStatus], ['status' => PublicationStatus::Unpublished->value], 'Menarik konten dari portal publik.', $request);

        return $content->refresh();
    }

    public function delete(Model $content, string $type, User $actor, Request $request, string $label): void
    {
        $old = $content->only(['title', 'status']) ?: $content->only(['question', 'status']);
        $id = $content->getKey();
        $content->delete();

        $this->logPublication($content, $type, 'deleted', (string) ($old['status'] ?? ''), null, 'Konten dihapus.', $actor, $request, $id);
        $this->audit->recordEvent($actor, 'public_portal.'.$type.'.deleted', 'public_portal_'.$type, (int) $id, $old, null, 'Menghapus '.$label.' portal publik.', $request);
    }

    /** @param array<string, mixed> $data */
    private function applyPublicationFields(Model $content, array $data): void
    {
        $status = (string) ($data['status'] ?? PublicationStatus::Draft->value);

        if (! in_array($status, PublicationStatus::values(), true)) {
            $status = PublicationStatus::Draft->value;
        }

        $publishedAt = ! empty($data['published_at'])
            ? Carbon::parse((string) $data['published_at'], 'Asia/Jakarta')
            : null;

        if ($status === PublicationStatus::Published->value && $publishedAt === null) {
            $publishedAt = now('Asia/Jakarta');
        }

        if ($status !== PublicationStatus::Published->value) {
            $publishedAt = null;
        }

        $content->setAttribute('status', $status);
        $content->setAttribute('published_at', $publishedAt);
    }

    /** @param array<string, mixed>|null $old */
    private function afterContentSave(Model $content, string $type, ?array $old, User $actor, Request $request, string $label): void
    {
        $action = $old === null ? 'created' : 'updated';
        $newStatus = (string) $content->getAttribute('status');

        $this->audit->record(
            $actor,
            'public_portal.'.$type.'.'.$action,
            $content,
            $old,
            $content->only(['title', 'question', 'slug', 'status', 'published_at']),
            ($old === null ? 'Menambahkan ' : 'Memperbarui ').$label.' portal publik.',
            $request,
        );

        if ($old === null || ($old['status'] ?? null) !== $newStatus) {
            $this->logPublication(
                $content,
                $type,
                $action,
                $old['status'] ?? null,
                $newStatus,
                $old === null ? 'Konten dibuat.' : 'Status publikasi berubah.',
                $actor,
                $request,
            );
        }
    }

    private function logPublication(
        Model $content,
        string $type,
        string $action,
        ?string $oldStatus,
        ?string $newStatus,
        ?string $note,
        User $actor,
        Request $request,
        ?int $publicationId = null,
    ): void {
        PublicPublicationHistory::create([
            'publication_type' => $type,
            'publication_id' => $publicationId ?? $content->getKey(),
            'action' => $action,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'note' => $note,
            'actor_id' => $actor->getKey(),
            'created_at' => now('Asia/Jakarta'),
        ]);
    }

    /** @param class-string<Model> $modelClass */
    private function uniqueSlug(string $modelClass, string $source, ?int $ignoreId = null): string
    {
        $base = Str::slug($source) ?: 'konten';
        $slug = $base;
        $counter = 2;

        while ($modelClass::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    private function nullable(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));

        return $value === '' ? null : $value;
    }
}
