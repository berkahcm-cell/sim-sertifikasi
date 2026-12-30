<?php

namespace App\Modules\WhatsAppNotification\Http\Controllers;

use App\Modules\UserManagement\Services\AuditLogService;
use App\Modules\WhatsAppNotification\Enums\WhatsAppTemplateCategory;
use App\Modules\WhatsAppNotification\Models\WhatsAppMessageTemplate;
use App\Modules\WhatsAppNotification\Services\TemplatePlaceholderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class TemplateController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewTemplates', WhatsAppMessageTemplate::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'category' => ['nullable', Rule::in(WhatsAppTemplateCategory::values())],
            'is_active' => ['nullable', Rule::in(['0', '1'])],
        ]);

        $templates = WhatsAppMessageTemplate::query()
            ->search($filters['search'] ?? null)
            ->when($filters['category'] ?? null, fn ($query, $category) => $query->where('category', $category))
            ->when(isset($filters['is_active']) && $filters['is_active'] !== '', fn ($query) => $query->where('is_active', $filters['is_active'] === '1'))
            ->withCount('logs')
            ->orderBy('category')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('whatsapp.templates.index', [
            'filters' => $filters,
            'templates' => $templates,
            'categoryOptions' => WhatsAppTemplateCategory::options(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('manageTemplates', WhatsAppMessageTemplate::class);

        return view('whatsapp.templates.form', [
            'template' => null,
            'categoryOptions' => WhatsAppTemplateCategory::options(),
            'placeholderOptions' => TemplatePlaceholderService::ALLOWED,
        ]);
    }

    public function store(Request $request, AuditLogService $audit): RedirectResponse
    {
        Gate::authorize('manageTemplates', WhatsAppMessageTemplate::class);

        $data = $this->validated($request);
        $template = WhatsAppMessageTemplate::query()->create($data);

        $audit->recordEvent(
            $request->user(),
            'whatsapp.template.create',
            'whatsapp_message_template',
            $template->getKey(),
            null,
            $this->auditValues($template),
            'Template pesan WhatsApp dibuat.',
            $request,
        );

        return redirect()
            ->route('whatsapp.templates.index')
            ->with('success', 'Template pesan WhatsApp berhasil dibuat.');
    }

    public function edit(WhatsAppMessageTemplate $template): View
    {
        Gate::authorize('manageTemplates', WhatsAppMessageTemplate::class);

        return view('whatsapp.templates.form', [
            'template' => $template,
            'categoryOptions' => WhatsAppTemplateCategory::options(),
            'placeholderOptions' => TemplatePlaceholderService::ALLOWED,
        ]);
    }

    public function update(Request $request, WhatsAppMessageTemplate $template, AuditLogService $audit): RedirectResponse
    {
        Gate::authorize('manageTemplates', WhatsAppMessageTemplate::class);

        $data = $this->validated($request, $template);
        $old = $this->auditValues($template);
        $template->fill($data)->save();

        $audit->recordEvent(
            $request->user(),
            'whatsapp.template.update',
            'whatsapp_message_template',
            $template->getKey(),
            $old,
            $this->auditValues($template),
            'Template pesan WhatsApp diperbarui.',
            $request,
        );

        return redirect()
            ->route('whatsapp.templates.index')
            ->with('success', 'Template pesan WhatsApp berhasil diperbarui.');
    }

    public function destroy(Request $request, WhatsAppMessageTemplate $template, AuditLogService $audit): RedirectResponse
    {
        Gate::authorize('manageTemplates', WhatsAppMessageTemplate::class);

        $old = $this->auditValues($template);
        $templateId = $template->getKey();
        $template->delete();

        $audit->recordEvent(
            $request->user(),
            'whatsapp.template.delete',
            'whatsapp_message_template',
            $templateId,
            $old,
            null,
            'Template pesan WhatsApp dihapus.',
            $request,
        );

        return redirect()
            ->route('whatsapp.templates.index')
            ->with('success', 'Template pesan WhatsApp berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?WhatsAppMessageTemplate $template = null): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('whatsapp_message_templates', 'name')->ignore($template?->getKey()),
            ],
            'category' => ['required', Rule::in(WhatsAppTemplateCategory::values())],
            'subject' => ['nullable', 'string', 'max:180'],
            'body' => ['required', 'string', 'max:'.(int) config('sim_serti.whatsapp.template_max_length', 10000)],
            'allowed_placeholders' => ['nullable', 'array'],
            'allowed_placeholders.*' => ['string', Rule::in(array_keys(TemplatePlaceholderService::ALLOWED))],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $placeholders = app(TemplatePlaceholderService::class);
        $body = trim(str_replace(["\r\n", "\r"], "\n", (string) $data['body']));

        try {
            $placeholders->assertValid($body);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([
                'body' => collect($exception->errors())->flatten()->first() ?? 'Placeholder tidak valid.',
            ]);
        }

        $used = $placeholders->extract($body);

        if (array_key_exists('allowed_placeholders', $data) && is_array($data['allowed_placeholders'])) {
            $allowed = $placeholders->normalizeAllowed($data['allowed_placeholders']);
            $notAllowed = array_values(array_diff($used, $allowed));

            if ($notAllowed !== []) {
                throw ValidationException::withMessages([
                    'allowed_placeholders' => 'Placeholder pada isi pesan tidak termasuk variabel yang diizinkan: {'.implode('}, {', $notAllowed).'}.',
                ]);
            }
        } else {
            $allowed = $used;
        }

        return [
            'name' => trim((string) $data['name']),
            'category' => $data['category'],
            'subject' => filled($data['subject'] ?? null) ? trim((string) $data['subject']) : null,
            'body' => $body,
            'allowed_placeholders' => array_values($allowed),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function auditValues(WhatsAppMessageTemplate $template): array
    {
        return [
            'name' => $template->name,
            'category' => $template->category,
            'subject' => $template->subject,
            'body' => $template->body,
            'allowed_placeholders' => $template->placeholderKeys(),
            'is_active' => (bool) $template->is_active,
        ];
    }
}
