<?php

namespace App\Modules\Certificates\Services;

use App\Models\User;
use App\Modules\Certification\Models\CertificateSetting;
use App\Modules\Certification\Models\CertificateTemplate;
use App\Modules\UserManagement\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pengelolaan template sertifikat berversi.
 *
 * Perubahan isi template menaikkan versi minor (mis. 1.0 -> 1.1) sehingga
 * template yang dipakai snapshot sertifikat lama tetap dapat ditelusuri.
 */
class CertificateTemplateService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly CertificateSettingService $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, Request $request): CertificateTemplate
    {
        return DB::transaction(function () use ($data, $actor, $request): CertificateTemplate {
            $template = CertificateTemplate::create([
                'code' => strtoupper(trim((string) $data['code'])),
                'name' => trim((string) $data['name']),
                'description' => $this->nullableString($data['description'] ?? null),
                'background_path' => $this->nullableString($data['background_path'] ?? null),
                'layout' => is_array($data['layout'] ?? null) ? $data['layout'] : null,
                'version' => $this->initialVersion($data['version'] ?? null),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'is_default' => false,
                'paper_size' => $this->paperSize($data['paper_size'] ?? null),
                'orientation' => $this->orientation($data['orientation'] ?? null),
                'label' => trim((string) ($data['label'] ?? config('sim_serti.certificate_pdf_label', 'DRAFT TEMPLATE'))),
                'updated_by' => $actor->getKey(),
            ]);

            $this->audit->record(
                $actor,
                'certificate.template.created',
                $template,
                null,
                $this->auditSnapshot($template),
                'Membuat template sertifikat baru.',
                $request,
            );

            return $template->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CertificateTemplate $template, array $data, User $actor, Request $request): CertificateTemplate
    {
        return DB::transaction(function () use ($template, $data, $actor, $request): CertificateTemplate {
            /** @var CertificateTemplate $locked */
            $locked = CertificateTemplate::query()->whereKey($template->getKey())->lockForUpdate()->firstOrFail();
            $old = $this->auditSnapshot($locked);

            $locked->fill([
                'code' => array_key_exists('code', $data) ? strtoupper(trim((string) $data['code'])) : $locked->code,
                'name' => array_key_exists('name', $data) ? trim((string) $data['name']) : $locked->name,
                'description' => array_key_exists('description', $data) ? $this->nullableString($data['description']) : $locked->description,
                'background_path' => array_key_exists('background_path', $data) ? $this->nullableString($data['background_path']) : $locked->background_path,
                'layout' => array_key_exists('layout', $data) ? (is_array($data['layout']) ? $data['layout'] : null) : $locked->layout,
                'paper_size' => array_key_exists('paper_size', $data) ? $this->paperSize($data['paper_size']) : $locked->paper_size,
                'orientation' => array_key_exists('orientation', $data) ? $this->orientation($data['orientation']) : $locked->orientation,
                'label' => array_key_exists('label', $data) ? trim((string) $data['label']) : $locked->label,
                'updated_by' => $actor->getKey(),
            ]);

            $contentChanged = $locked->isDirty([
                'code',
                'name',
                'description',
                'background_path',
                'layout',
                'paper_size',
                'orientation',
                'label',
            ]);

            if ($contentChanged) {
                $locked->version = $this->bumpMinor((string) $locked->version);
            }

            $locked->save();

            $this->audit->record(
                $actor,
                'certificate.template.updated',
                $locked,
                $old,
                $this->auditSnapshot($locked->refresh()),
                $contentChanged
                    ? 'Memperbarui template sertifikat dan menaikkan versi minor.'
                    : 'Memperbarui metadata template sertifikat.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function activate(CertificateTemplate $template, User $actor, Request $request): CertificateTemplate
    {
        return DB::transaction(function () use ($template, $actor, $request): CertificateTemplate {
            /** @var CertificateTemplate $locked */
            $locked = CertificateTemplate::query()->whereKey($template->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->is_active) {
                return $locked;
            }

            $locked->forceFill(['is_active' => true, 'updated_by' => $actor->getKey()])->save();

            $this->audit->record(
                $actor,
                'certificate.template.activated',
                $locked,
                ['is_active' => false],
                ['is_active' => true],
                'Mengaktifkan template sertifikat.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function deactivate(CertificateTemplate $template, User $actor, Request $request): CertificateTemplate
    {
        return DB::transaction(function () use ($template, $actor, $request): CertificateTemplate {
            /** @var CertificateTemplate $locked */
            $locked = CertificateTemplate::query()->whereKey($template->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->is_active) {
                return $locked;
            }

            if ($locked->is_default) {
                throw ValidationException::withMessages([
                    'template' => 'Template default tidak dapat dinonaktifkan sebelum template lain ditetapkan sebagai default.',
                ]);
            }

            $activeCount = CertificateTemplate::query()->where('is_active', true)->count();

            if ($activeCount <= 1) {
                throw ValidationException::withMessages([
                    'template' => 'Minimal satu template sertifikat aktif harus tersedia.',
                ]);
            }

            $locked->forceFill(['is_active' => false, 'updated_by' => $actor->getKey()])->save();

            $this->audit->record(
                $actor,
                'certificate.template.deactivated',
                $locked,
                ['is_active' => true],
                ['is_active' => false],
                'Menonaktifkan template sertifikat.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function setDefault(CertificateTemplate $template, User $actor, Request $request): CertificateTemplate
    {
        return DB::transaction(function () use ($template, $actor, $request): CertificateTemplate {
            /** @var CertificateTemplate $locked */
            $locked = CertificateTemplate::query()->whereKey($template->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->is_active) {
                throw ValidationException::withMessages([
                    'template' => 'Template yang tidak aktif tidak dapat dijadikan default.',
                ]);
            }

            $oldDefaultId = CertificateTemplate::query()->where('is_default', true)->value('id');

            CertificateTemplate::query()
                ->where('is_default', true)
                ->update(['is_default' => false, 'updated_by' => $actor->getKey(), 'updated_at' => now()]);

            $locked->forceFill(['is_default' => true, 'updated_by' => $actor->getKey()])->save();

            $setting = CertificateSetting::query()->orderBy('id')->lockForUpdate()->first()
                ?? $this->settings->current();

            $oldSettingTemplateId = $setting->default_template_id;

            $setting->forceFill([
                'default_template_id' => $locked->getKey(),
                'updated_by' => $actor->getKey(),
            ])->save();

            $this->audit->record(
                $actor,
                'certificate.template.default_set',
                $locked,
                ['default_template_id' => $oldDefaultId, 'setting_default_template_id' => $oldSettingTemplateId],
                ['default_template_id' => $locked->getKey(), 'setting_default_template_id' => $locked->getKey()],
                'Menetapkan template sertifikat sebagai default.',
                $request,
            );

            return $locked->refresh();
        });
    }

    public function bumpMinor(string $version): string
    {
        if (! preg_match('/^(\d+)\.(\d+)(?:\.(\d+))?$/', trim($version), $matches)) {
            return '1.1';
        }

        $major = (int) $matches[1];
        $minor = (int) $matches[2];
        $patch = isset($matches[3]) ? (int) $matches[3] : 0;

        if (isset($matches[3])) {
            return sprintf('%d.%d.%d', $major, $minor, $patch + 1);
        }

        return sprintf('%d.%d', $major, $minor + 1);
    }

    private function initialVersion(mixed $value): string
    {
        $value = trim((string) $value);

        return preg_match('/^\d+\.\d+(?:\.\d+)?$/', $value) ? $value : '1.0';
    }

    private function paperSize(mixed $value): string
    {
        return match (strtolower(trim((string) $value))) {
            'letter' => 'Letter',
            'legal' => 'Legal',
            default => 'A4',
        };
    }

    private function orientation(mixed $value): string
    {
        return strtolower(trim((string) $value)) === 'landscape' ? 'landscape' : 'portrait';
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function auditSnapshot(CertificateTemplate $template): array
    {
        return [
            'code' => $template->code,
            'name' => $template->name,
            'description' => $template->description,
            'background_path' => $template->background_path,
            'layout' => $template->layout,
            'version' => $template->version,
            'is_active' => $template->is_active,
            'is_default' => $template->is_default,
            'paper_size' => $template->paper_size,
            'orientation' => $template->orientation,
            'label' => $template->label,
        ];
    }
}
