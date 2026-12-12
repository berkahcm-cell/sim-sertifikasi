<?php

namespace App\Modules\Registration\Services;

use App\Enums\Apl02Status;
use App\Modules\Registration\Models\Apl02Form;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Validation\ValidationException;

class Apl02PdfService
{
    /**
     * Render PDF APL-02 dari snapshot pengajuan resmi.
     *
     * Identitas LSP hanya memakai konfigurasi aplikasi. Logo, alamat, dan
     * nomor lisensi tidak ditambahkan sebelum tersedia aset resmi LSP.
     */
    public function output(Apl02Form $form): string
    {
        if (! $form->isSubmitted() && ! $form->status->isFinal()) {
            throw ValidationException::withMessages([
                'apl02' => 'PDF APL-02 hanya tersedia setelah formulir diajukan.',
            ]);
        }

        $form->loadMissing(['registration.applicant', 'registration.scheme', 'registration.mitra', 'registration.tuk', 'schemeVersion']);
        $snapshot = $form->snapshot ?: $this->fallbackSnapshot($form);

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(
            view('apl02.pdf.form', [
                'form' => $form,
                'snapshot' => $snapshot,
                'organization' => (string) config('sim_serti.organization', 'LSP Komsindo'),
            ])->render(),
            'UTF-8',
        );
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function filename(Apl02Form $form): string
    {
        $number = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $form->displayNumber()) ?: 'APL02';

        return $number.'.pdf';
    }

    /**
     * Snapshot minimal untuk formulir lama yang sudah final sebelum kolom
     * snapshot tersedia. Tidak mengubah data sumber.
     *
     * @return array<string, mixed>
     */
    private function fallbackSnapshot(Apl02Form $form): array
    {
        $form->loadMissing(['answers.performanceCriterion', 'answers.attachments']);

        return [
            'form' => [
                'number' => $form->form_number,
                'version' => $form->form_version,
                'status' => $form->status === Apl02Status::Accepted ? Apl02Status::Accepted->value : Apl02Status::Submitted->value,
            ],
            'registration' => [
                'number' => $form->registration?->registration_number,
                'scheme' => $form->registration?->scheme?->name,
                'scheme_code' => $form->registration?->scheme?->code,
                'mitra' => $form->registration?->mitra?->name,
                'tuk' => $form->registration?->tuk?->name,
                'scheme_version' => $form->schemeVersion?->version,
            ],
            'applicant' => [
                'name' => $form->applicant?->name,
                'nik_masked' => $form->applicant?->maskedNik(),
                'email' => $form->applicant?->email,
            ],
            'units' => [],
            'statement' => [
                'text' => $form->statementText(),
                'version' => (string) config('sim_serti.apl02_statement_version', '1.0'),
                'accepted' => true,
            ],
            'submitted_at' => $form->submitted_at?->toIso8601String(),
        ];
    }
}
