<?php

namespace App\Modules\ApplicationSettings\Http\Controllers;

use App\Models\User;
use App\Modules\ApplicationSettings\Services\ApplicationSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NumberingController extends Controller
{
    public function __construct(private readonly ApplicationSettingsService $settings) {}

    public function edit(): View
    {
        Gate::authorize('settings.view');

        return view('application-settings.numbering', [
            'numbering' => $this->settings->numbering(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        Gate::authorize('settings.update');

        $data = $request->validate([
            'registration_number_prefix' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'registration_number_organization_code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'registration_number_format' => ['required', 'string', 'max:80'],
            'registration_number_sequence_length' => ['required', 'integer', 'min:3', 'max:10'],
            'invoice_number_prefix' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'invoice_number_format' => ['required', 'string', 'max:80'],
            'invoice_number_sequence_length' => ['required', 'integer', 'min:4', 'max:10'],
            'payment_number_prefix' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'payment_number_format' => ['required', 'string', 'max:80'],
            'payment_number_sequence_length' => ['required', 'integer', 'min:4', 'max:10'],
            'assessment_admin_organization_code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9._\/-]+$/'],
            'assessment_admin_sequence_length' => ['required', 'integer', 'min:3', 'max:10'],
            'assessment_admin_number_format' => ['required', 'string', 'max:100'],
        ]);

        $errors = [];
        $this->collectFormatErrors($data['registration_number_format'], 'registration_number_format', true, $errors);
        $this->collectFormatErrors($data['invoice_number_format'], 'invoice_number_format', false, $errors);
        $this->collectFormatErrors($data['payment_number_format'], 'payment_number_format', false, $errors);
        $this->collectFormatErrors($data['assessment_admin_number_format'], 'assessment_admin_number_format', false, $errors);

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        /** @var User $actor */
        $actor = $request->user();
        $this->settings->updateNumbering($data, $actor, $request);

        return redirect()->route('admin.application-settings.numbering.edit')
            ->with('success', 'Pengaturan penomoran dokumen berhasil disimpan.');
    }

    /**
     * @param  array<string, string>  $errors
     */
    private function collectFormatErrors(string $format, string $field, bool $sequenceAtEnd, array &$errors): void
    {
        $format = trim($format);

        if (! str_contains($format, '{sequence}')) {
            $errors[$field] = 'Format wajib memuat token {sequence}.';

            return;
        }

        $stripped = str_replace(['{prefix}', '{org}', '{year}', '{month}', '{day}', '{sequence}'], '', $format);
        if (preg_match('/[{}]/', $stripped)) {
            $errors[$field] = 'Format memuat token yang tidak dikenal.';

            return;
        }

        if ($sequenceAtEnd && ! str_ends_with($format, '{sequence}')) {
            $errors[$field] = 'Token {sequence} harus berada di akhir format nomor pendaftaran.';
        }
    }
}
