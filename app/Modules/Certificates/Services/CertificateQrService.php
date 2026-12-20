<?php

namespace App\Modules\Certificates\Services;

use App\Modules\Certification\Models\Certificate;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Pembuatan QR Code SVG (tanpa ketergantungan GD/Imagick) yang mengarah ke
 * halaman verifikasi publik `/verify/{token}`.
 */
class CertificateQrService
{
    public function buildSvg(string $verificationUrl, int $size = 240): string
    {
        $url = trim($verificationUrl);

        if ($url === '') {
            throw new RuntimeException('URL verifikasi sertifikat belum tersedia.');
        }

        $renderer = new ImageRenderer(
            new RendererStyle($size, 2),
            new SvgImageBackEnd,
        );

        return (new Writer($renderer))->writeString($url);
    }

    public function store(Certificate $certificate, string $verificationUrl): string
    {
        $svg = $this->buildSvg($verificationUrl);
        $path = sprintf(
            'certificates/qr/%d-%s.svg',
            $certificate->getKey(),
            substr(hash('sha256', $svg), 0, 12),
        );

        Storage::disk('local')->put($path, $svg);

        return $path;
    }

    public function dataUri(string $svg): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    public function storedOrGeneratedSvg(Certificate $certificate): string
    {
        $disk = Storage::disk('local');

        if (filled($certificate->qr_code_path) && $disk->exists((string) $certificate->qr_code_path)) {
            $svg = (string) $disk->get((string) $certificate->qr_code_path);

            if ($svg !== '') {
                return $svg;
            }
        }

        $url = (string) ($certificate->verification_url ?: $this->verificationUrl($certificate));

        return $this->buildSvg($url);
    }

    public function dataUriFor(Certificate $certificate): string
    {
        return $this->dataUri($this->storedOrGeneratedSvg($certificate));
    }

    public function verificationUrl(Certificate $certificate): string
    {
        if (filled($certificate->verification_token)) {
            return url('/verify/'.$certificate->verification_token);
        }

        return (string) $certificate->verification_url;
    }
}
