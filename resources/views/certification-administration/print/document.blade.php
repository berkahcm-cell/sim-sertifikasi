@php
    $document = $document ?? null;
    $template = $template ?? null;
    $isDraft = (bool) ($isDraft ?? true);
    $autoPrint = (bool) ($autoPrint ?? false);
    $previewMode = (bool) ($preview ?? false);
    $orientation = ($orientation ?? 'portrait') === 'landscape' ? 'landscape' : 'portrait';
    $statusEnum = $document ? \App\Modules\CertificationAdministration\Support\DocumentStatus::tryFrom((string) $document->status) : null;
    $documentNumber = $document?->document_number;
    $documentVersion = $document?->version;
    $maxWidth = $orientation === 'landscape' ? '277mm' : '194mm';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title ?? 'Dokumen Administrasi Asesmen' }} &middot; {{ $internalLabel ?? 'DOKUMEN INTERNAL LSP KOMSINDO' }}</title>
    <style>
        @page { size: A4 {{ $orientation }}; margin: 14mm 12mm 18mm 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; background: #eceff3; color: #111827; font-family: "DejaVu Sans", Arial, Helvetica, sans-serif; font-size: 10.5px; line-height: 1.4; }
        .toolbar { position: sticky; top: 0; z-index: 10; background: #1e3a8a; color: #fff; padding: 8px 14px; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; }
        .toolbar .title { font-weight: 700; font-size: 12px; }
        .toolbar a, .toolbar button { border: 1px solid rgba(255,255,255,.55); background: transparent; color: #fff; padding: 5px 10px; border-radius: 4px; font-size: 10.5px; text-decoration: none; cursor: pointer; }
        .toolbar a:hover, .toolbar button:hover { background: rgba(255,255,255,.15); }
        .sheet { width: {{ $maxWidth }}; max-width: 100%; margin: 14px auto; background: #fff; padding: 16mm 13mm; box-shadow: 0 2px 12px rgba(0,0,0,.12); }
        .internal-bar { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 6px; border: 1px solid #111827; padding: 4px 7px; margin-bottom: 10px; font-size: 8.5px; font-weight: 700; letter-spacing: .4px; text-transform: uppercase; }
        .kop { display: table; width: 100%; border-bottom: 2px solid #111827; padding-bottom: 8px; margin-bottom: 10px; }
        .kop-logo, .kop-text { display: table-cell; vertical-align: middle; }
        .kop-logo { width: 72px; padding-right: 10px; }
        .kop-logo img { max-width: 68px; max-height: 68px; }
        .kop-org { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .3px; }
        .kop-address { font-size: 9px; color: #374151; margin-top: 2px; }
        .kop-custom { font-size: 9px; color: #374151; margin-top: 3px; white-space: pre-line; }
        .doc-heading { margin: 10px 0 4px; text-align: center; }
        .doc-heading h1 { margin: 0; font-size: 15px; letter-spacing: .6px; text-transform: uppercase; text-decoration: underline; }
        .doc-heading .subtitle { margin-top: 3px; font-size: 9.5px; color: #374151; }
        .badge-row { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; margin: 7px 0 10px; }
        .badge { display: inline-block; border: 1.5px solid #b91c1c; color: #b91c1c; background: #fef2f2; padding: 2px 8px; font-size: 9px; font-weight: 700; letter-spacing: .8px; text-transform: uppercase; }
        .badge.final { border-color: #15803d; color: #15803d; background: #f0fdf4; }
        .badge.neutral { border-color: #374151; color: #374151; background: #f9fafb; }
        .meta { font-size: 9px; color: #374151; margin-bottom: 10px; }
        .section { margin: 11px 0 8px; page-break-inside: avoid; }
        .section-title { font-size: 10.5px; font-weight: 700; margin: 0 0 4px; padding: 3px 0; border-bottom: 1px solid #9ca3af; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 8px; font-size: 9.5px; }
        table.data th, table.data td { border: 1px solid #6b7280; padding: 3px 5px; vertical-align: top; text-align: left; word-break: break-word; }
        table.data th { background: #f3f4f6; font-weight: 700; }
        table.kv td:first-child { width: 28%; background: #f9fafb; font-weight: 700; }
        .empty { color: #6b7280; font-style: italic; font-size: 9.5px; }
        .paragraph { font-size: 9.5px; margin: 0 0 8px; white-space: pre-line; }
        .signature-table { width: 100%; border-collapse: collapse; margin-top: 14px; page-break-inside: avoid; }
        .signature-table td { width: 50%; border: 0; padding: 0 8px; vertical-align: top; text-align: center; font-size: 9.5px; }
        .signature-label { font-weight: 700; margin-bottom: 2px; }
        .signature-space { height: 58px; display: flex; align-items: flex-end; justify-content: center; }
        .signature-name { border-top: 1px solid #111827; padding-top: 3px; min-width: 150px; display: inline-block; }
        .doc-footer { margin-top: 14px; padding-top: 6px; border-top: 1px solid #9ca3af; font-size: 8.5px; color: #374151; }
        .doc-footer .footer-custom { margin-bottom: 4px; white-space: pre-line; }
        .draft-note { margin-top: 8px; border: 1px dashed #b91c1c; color: #991b1b; padding: 5px 7px; font-size: 8.5px; }
        .print-hint { max-width: 194mm; margin: 8px auto; font-size: 9px; color: #4b5563; text-align: center; }
        @media print {
            body { background: #fff; }
            .toolbar, .print-hint { display: none !important; }
            .sheet { width: auto; max-width: none; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div class="title">{{ $title ?? 'Dokumen Administrasi Asesmen' }}</div>
        <div>
            @if (! empty($backUrl))
                <a href="{{ $backUrl }}">Kembali</a>
            @endif
            <button type="button" onclick="window.print()">Cetak / Simpan PDF Browser</button>
        </div>
    </div>

    <div class="sheet">
        <div class="internal-bar">
            <span>{{ $internalLabel }}</span>
            <span>Bukan dokumen resmi BNSP</span>
        </div>

        <div class="kop">
            @if (! empty($logoDataUri))
                <div class="kop-logo">
                    <img src="{{ $logoDataUri }}" alt="Logo LSP">
                </div>
            @endif
            <div class="kop-text">
                <div class="kop-org">{{ $organizationName }}</div>
                <div class="kop-address">{{ $organizationAddress }}</div>
                <div class="kop-address">{{ $organizationContact }} @if ($organizationLicense) &middot; No. Lisensi: {{ $organizationLicense }} @endif</div>
                @if ($template?->kop_text)
                    <div class="kop-custom">{{ $template->kop_text }}</div>
                @endif
                @if ($template?->header_html)
                    <div class="kop-custom">{{ $template->header_html }}</div>
                @endif
            </div>
        </div>

        <div class="doc-heading">
            <h1>{{ $title ?? 'Dokumen Administrasi Asesmen' }}</h1>
            @if (! empty($subtitle))
                <div class="subtitle">{{ $subtitle }}</div>
            @endif
        </div>

        <div class="badge-row">
            @if ($isDraft)
                <span class="badge">{{ $draftLabel ?? 'DRAFT' }} &middot; Belum Final</span>
                @if ($document)
                    <span class="badge neutral">{{ $statusEnum?->label() ?? ucfirst((string) $document->status) }}</span>
                @endif
                <span class="badge neutral">Nomor: {{ $documentNumber ?: 'Belum bernomor' }}</span>
                <span class="badge neutral">Versi: {{ $documentVersion ?? 'Draf' }}</span>
            @else
                <span class="badge final">FINAL</span>
                <span class="badge neutral">Nomor: {{ $documentNumber ?: '-' }}</span>
                <span class="badge neutral">Versi: {{ $documentVersion ?? '-' }}</span>
                @if ($statusEnum)
                    <span class="badge neutral">{{ $statusEnum->label() }}</span>
                @endif
            @endif
            @if ($previewMode)
                <span class="badge neutral">Pratinjau</span>
            @endif
            @if ($template)
                <span class="badge neutral">Template: {{ $template->code }} v{{ $template->version }}</span>
            @else
                <span class="badge neutral">Template bawaan internal</span>
            @endif
        </div>

        @if ($isDraft)
            <div class="draft-note">
                @if ($document)
                    Dokumen ini berstatus {{ strtoupper($statusEnum?->label() ?? 'DRAF') }} dan belum final. Nomor dokumen baru dibuat saat finalisasi/pencetakan resmi. Jangan diperlakukan sebagai dokumen final.
                @else
                    Halaman ini adalah pratinjau template. Dokumen final akan memuat nomor dokumen, versi, dan status setelah data nyata dicetak.
                @endif
            </div>
        @endif

        <div class="meta">
            Dicetak dari SIM-SERTI KOMSINDO pada {{ $generatedAt->format('d-m-Y H:i') }} WIB @if ($document?->first_printed_at) &middot; Pertama dicetak {{ $document->first_printed_at->timezone('Asia/Jakarta')->format('d-m-Y H:i') }} WIB &middot; Jumlah cetak {{ $document->print_count }} @endif.
        </div>

        @foreach (($blocks ?? []) as $block)
            @php $blockType = $block['type'] ?? 'text'; @endphp
            @if ($blockType === 'kv')
                <div class="section">
                    @if (! empty($block['title']))
                        <div class="section-title">{{ $block['title'] }}</div>
                    @endif
                    <table class="data kv">
                        <tbody>
                            @forelse (($block['rows'] ?? []) as $label => $value)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td>{!! nl2br(e((string) ($value ?? '-'))) !!}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="empty">Belum ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @elseif ($blockType === 'table')
                <div class="section">
                    @if (! empty($block['title']))
                        <div class="section-title">{{ $block['title'] }}</div>
                    @endif
                    <table class="data">
                        <thead>
                            <tr>
                                @foreach (($block['headers'] ?? []) as $header)
                                    <th>{{ $header }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse (($block['rows'] ?? []) as $row)
                                <tr>
                                    @foreach ((array) $row as $cell)
                                        <td>{!! nl2br(e((string) ($cell ?? '-'))) !!}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ max(1, count($block['headers'] ?? [])) }}" class="empty">Belum ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            @else
                <div class="section">
                    @if (! empty($block['title']))
                        <div class="section-title">{{ $block['title'] }}</div>
                    @endif
                    <p class="paragraph">{!! nl2br(e((string) ($block['text'] ?? ''))) !!}</p>
                </div>
            @endif
        @endforeach

        @php $signerList = array_values((array) ($signers ?? [])); @endphp
        @if ($signerList !== [])
            <table class="signature-table">
                <tr>
                    @foreach ($signerList as $signer)
                        <td>
                            <div class="signature-label">{{ $signer['label'] ?? 'Penandatangan' }}</div>
                            <div class="signature-space"></div>
                            <div class="signature-name">{{ $signer['name'] ?? '................................' }}</div>
                            @if (! empty($signer['title']))
                                <div>{{ $signer['title'] }}</div>
                            @endif
                        </td>
                    @endforeach
                </tr>
            </table>
        @endif

        <div class="doc-footer">
            @if (! empty($footerText))
                <div class="footer-custom">{{ $footerText }}</div>
            @endif
            <div>{{ $internalLabel }} &middot; Dokumen internal LSP Komsindo, bukan dokumen resmi BNSP. Tanda tangan tidak dipalsukan dan diisi sesuai mekanisme resmi LSP.</div>
            @if ($document?->content_hash)
                <div>Hash konten: {{ $document->content_hash }}</div>
            @endif
            <div>Dihasilkan {{ $generatedAt->format('d-m-Y H:i') }} WIB &middot; Ukuran {{ $template?->paper_size ?? 'A4' }} {{ $orientation === 'landscape' ? 'lanskap' : 'potret' }}.</div>
        </div>
    </div>

    <div class="print-hint">Gunakan tombol Cetak untuk mencetak atau menyimpan sebagai PDF. Unduhan PDF resmi tersedia dari tombol PDF di halaman daftar/pratinjau.</div>

    @if ($autoPrint)
        <script>
            window.addEventListener('load', function () {
                window.setTimeout(function () { window.print(); }, 250);
            });
        </script>
    @endif
</body>
</html>
