<?php

namespace App\Modules\CertificationAdministration\Services;

use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use App\Modules\CertificationAdministration\Models\AssessmentAdminTemplate;
use App\Modules\CertificationAdministration\Support\TemplateType;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class TemplateService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicationSettingsService $appSettings,
    ) {}

    /** @return array<string, mixed> */
    public function payload(array $data): array
    {
        return [
            'code' => strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'document_type' => (string) $data['document_type'],
            'version' => max(1, (int) ($data['version'] ?? 1)),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'paper_size' => 'A4',
            'orientation' => in_array($data['orientation'] ?? 'portrait', ['portrait', 'landscape'], true)
                ? ($data['orientation'] ?? 'portrait')
                : 'portrait',
            'header_title' => $this->nullable($data['header_title'] ?? null),
            'header_subtitle' => $this->nullable($data['header_subtitle'] ?? null),
            'kop_text' => $this->nullable($data['kop_text'] ?? null),
            'header_html' => $this->nullable($data['header_html'] ?? null),
            'footer_text' => $this->nullable($data['footer_text'] ?? null),
            'signer_config' => $this->normalizeSigners($data['signer_config'] ?? null),
            'settings' => is_array($data['settings'] ?? null) ? $data['settings'] : [],
        ];
    }

    public function create(array $data, User $actor, Request $request): AssessmentAdminTemplate
    {
        $payload = $this->payload($data);
        $this->assertType($payload['document_type']);

        if (AssessmentAdminTemplate::query()->where('code', $payload['code'])->exists()) {
            throw ValidationException::withMessages(['code' => 'Kode template sudah digunakan.']);
        }

        $template = AssessmentAdminTemplate::create([
            ...$payload,
            'created_by' => $actor->getKey(),
            'updated_by' => $actor->getKey(),
        ]);

        if ($template->is_active) {
            $this->deactivateOthers($template, $actor);
        }

        $this->audit->record($actor, 'assessment_admin.template_created', $template, null, $template->only(['code', 'document_type', 'version', 'is_active']), 'Membuat template dokumen administrasi.', $request);

        return $template->refresh();
    }

    public function update(AssessmentAdminTemplate $template, array $data, User $actor, Request $request): AssessmentAdminTemplate
    {
        $old = $template->only(['name', 'document_type', 'version', 'is_active', 'orientation', 'paper_size', 'header_title', 'footer_text']);

        $payload = $this->payload([...$template->toArray(), ...$data]);
        $this->assertType($payload['document_type']);

        if (isset($data['code'])) {
            $payload['code'] = strtoupper(trim((string) $data['code']));
            if (AssessmentAdminTemplate::query()->where('code', $payload['code'])->whereKeyNot($template->getKey())->exists()) {
                throw ValidationException::withMessages(['code' => 'Kode template sudah digunakan.']);
            }
        } else {
            $payload['code'] = $template->code;
        }

        if (! isset($data['version'])) {
            $payload['version'] = max((int) $template->version + 1, (int) $payload['version']);
        }

        $template->fill([
            ...$payload,
            'updated_by' => $actor->getKey(),
        ])->save();

        if ($template->is_active) {
            $this->deactivateOthers($template, $actor);
        }

        $this->audit->record($actor, 'assessment_admin.template_updated', $template, $old, $template->only(['name', 'document_type', 'version', 'is_active', 'orientation', 'paper_size']), 'Memperbarui template dokumen administrasi.', $request);

        return $template->refresh();
    }

    public function activate(AssessmentAdminTemplate $template, User $actor, Request $request): AssessmentAdminTemplate
    {
        $template->forceFill(['is_active' => true, 'updated_by' => $actor->getKey()])->save();
        $this->deactivateOthers($template, $actor);
        $this->audit->record($actor, 'assessment_admin.template_activated', $template, ['is_active' => false], ['is_active' => true], 'Mengaktifkan template dokumen.', $request);

        return $template->refresh();
    }

    public function deactivate(AssessmentAdminTemplate $template, User $actor, Request $request): AssessmentAdminTemplate
    {
        $template->forceFill(['is_active' => false, 'updated_by' => $actor->getKey()])->save();
        $this->audit->record($actor, 'assessment_admin.template_deactivated', $template, ['is_active' => true], ['is_active' => false], 'Menonaktifkan template dokumen.', $request);

        return $template->refresh();
    }

    public function uploadLogo(AssessmentAdminTemplate $template, UploadedFile $file, User $actor, Request $request): AssessmentAdminTemplate
    {
        $disk = Storage::disk('local');
        $path = $file->storeAs(
            'assessment-admin/templates/'.$template->getKey(),
            'logo-'.now()->format('YmdHis').'-'.substr(hash('sha256', $file->getClientOriginalName().microtime(true)), 0, 8).'.'.strtolower($file->getClientOriginalExtension() ?: 'png'),
            'local',
        );

        $old = $template->logo_path;
        $template->forceFill([
            'logo_path' => $path,
            'logo_mime' => $file->getMimeType() ?: 'image/png',
            'updated_by' => $actor->getKey(),
        ])->save();

        if ($old && $old !== $path && $disk->exists($old)) {
            $disk->delete($old);
        }

        $this->audit->record($actor, 'assessment_admin.template_logo_uploaded', $template, ['logo_path' => $old], ['logo_path' => $path, 'logo_mime' => $template->logo_mime], 'Mengunggah logo template dokumen.', $request);

        return $template->refresh();
    }

    public function activeTemplate(?TemplateType $type): ?AssessmentAdminTemplate
    {
        if (! $type instanceof TemplateType) {
            return null;
        }

        return AssessmentAdminTemplate::query()
            ->where('document_type', $type->value)
            ->where('is_active', true)
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->first();
    }

    public function logoDataUri(?AssessmentAdminTemplate $template): ?string
    {
        $candidates = [];

        if ($template?->logo_path) {
            $candidates[] = $template->logo_path;
        }

        $configured = config('sim_serti.assessment_admin.logo_path');

        if ($configured) {
            $candidates[] = $configured;
        }

        $appLogoPath = $this->appSettings->logoPath();

        if ($appLogoPath) {
            $candidates[] = $appLogoPath;
        }

        foreach (array_unique($candidates) as $path) {
            try {
                if (Storage::disk('local')->exists($path)) {
                    $mime = $template?->logo_mime ?: (Storage::disk('local')->mimeType($path) ?: 'image/png');
                    $data = base64_encode((string) Storage::disk('local')->get($path));

                    return 'data:'.$mime.';base64,'.$data;
                }
            } catch (\Throwable) {
                // Abaikan logo yang tidak dapat dibaca; dokumen tetap dicetak tanpa logo.
            }
        }

        return null;
    }

    /** @return list<array{label: string, name: string, title: string}> */
    public function signers(?AssessmentAdminTemplate $template, array $fallback = []): array
    {
        $configured = $template?->signer_config;

        if (is_array($configured) && $configured !== []) {
            $normalized = [];

            foreach ($configured as $signer) {
                if (! is_array($signer)) {
                    continue;
                }
                $label = trim((string) ($signer['label'] ?? ''));
                $name = trim((string) ($signer['name'] ?? ''));
                if ($label === '' && $name === '') {
                    continue;
                }
                $normalized[] = [
                    'label' => $label ?: 'Penandatangan',
                    'name' => $name ?: '................................',
                    'title' => trim((string) ($signer['title'] ?? '')),
                ];
            }

            if ($normalized !== []) {
                return $normalized;
            }
        }

        if ($fallback !== []) {
            return array_values($fallback);
        }

        return [
            ['label' => 'Asesor / Pelaksana', 'name' => '................................', 'title' => ''],
            ['label' => 'Pemeriksa Administratif LSP', 'name' => '................................', 'title' => ''],
        ];
    }

    private function deactivateOthers(AssessmentAdminTemplate $template, User $actor): void
    {
        AssessmentAdminTemplate::query()
            ->where('document_type', $template->document_type)
            ->whereKeyNot($template->getKey())
            ->where('is_active', true)
            ->update(['is_active' => false, 'updated_by' => $actor->getKey(), 'updated_at' => now()]);
    }

    private function assertType(string $type): void
    {
        if (TemplateType::tryFrom($type) === null) {
            throw ValidationException::withMessages(['document_type' => 'Jenis template tidak dikenal.']);
        }
    }

    private function nullable(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed === '' ? null : $trimmed;
    }

    /** @return list<array{label: string, name: string, title: string}> */
    private function normalizeSigners(mixed $signers): array
    {
        if (is_string($signers)) {
            $decoded = json_decode($signers, true);
            $signers = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($signers)) {
            return [];
        }

        $normalized = [];

        foreach ($signers as $signer) {
            if (! is_array($signer)) {
                continue;
            }

            $label = trim((string) ($signer['label'] ?? ''));
            $name = trim((string) ($signer['name'] ?? ''));
            $title = trim((string) ($signer['title'] ?? ''));

            if ($label === '' && $name === '' && $title === '') {
                continue;
            }

            $normalized[] = [
                'label' => $label ?: 'Penandatangan',
                'name' => $name,
                'title' => $title,
            ];
        }

        return array_slice($normalized, 0, 4);
    }
}
