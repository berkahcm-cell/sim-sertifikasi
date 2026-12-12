<?php

namespace App\Modules\Registration\Services;

use App\Modules\Registration\Models\Apl01Form;
use Dompdf\Dompdf;
use Dompdf\Options;

class Apl01PdfService
{
    /**
     * Render the official APL-01 document to PDF bytes.
     *
     * Identitas LSP hanya memakai konfigurasi aplikasi. Logo, alamat, dan
     * nomor lisensi tidak ditambahkan sebelum tersedia aset resmi LSP.
     */
    public function output(Apl01Form $form): string
    {
        $form->loadMissing([
            'registration.applicant',
            'registration.scheme',
            'registration.mitra',
            'registration.tuk',
            'currentDocuments.requirement',
        ]);

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml(
            view('apl01.pdf.form', [
                'form' => $form,
                'registration' => $form->registration,
                'statement' => (string) config('sim_serti.apl01_statement'),
            ])->render(),
            'UTF-8',
        );
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function filename(Apl01Form $form): string
    {
        $number = preg_replace('/[^A-Za-z0-9\-_]+/', '-', $form->displayNumber()) ?: 'APL01';

        return $number.'.pdf';
    }
}
