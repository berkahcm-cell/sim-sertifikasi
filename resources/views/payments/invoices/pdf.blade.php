<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111; margin: 24px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .muted { color: #555; }
        .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 16px; }
        .row { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .row td { vertical-align: top; padding: 2px 0; }
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.items th, table.items td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; }
        table.items th { background: #f3f4f6; }
        .text-end { text-align: right; }
        .total { font-size: 13px; font-weight: bold; }
        .note { margin-top: 18px; padding: 10px; border: 1px solid #ddd; background: #fafafa; }
        .badge { display: inline-block; padding: 2px 6px; border: 1px solid #999; border-radius: 3px; font-size: 10px; }
        .draft { color: #b91c1c; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h1>INVOICE {{ $invoice->invoice_number }}</h1>
        <div class="muted">{{ config('sim_serti.organization', 'LSP Komsindo') }} &middot; SIM-SERTI KOMSINDO</div>
        <div class="muted">Dokumen internal &middot; dicetak {{ $generatedAt->format('d-m-Y H:i') }} WIB</div>
        @if ($invoice->invoice_status === \App\Enums\InvoiceStatus::Draft)
            <div class="draft">DRAFT &mdash; BELUM DITERBITKAN</div>
        @endif
    </div>

    <table class="row">
        <tr>
            <td style="width: 50%;">
                <strong>Ditagihkan kepada:</strong><br>
                {{ $invoice->applicant?->name ?? '-' }}<br>
                @if ($invoice->applicant?->email){{ $invoice->applicant->email }}<br>@endif
                No. Pendaftaran: {{ $invoice->registration?->registration_number ?? '-' }}
            </td>
            <td style="width: 50%;">
                <strong>Detail Invoice:</strong><br>
                Tanggal: {{ $invoice->invoice_date?->format('d-m-Y') ?? '-' }}<br>
                Jatuh Tempo: {{ $invoice->due_date?->format('d-m-Y') ?? '-' }}<br>
                Status: <span class="badge">{{ $invoice->invoice_status?->label() ?? '-' }}</span><br>
                Skema: {{ $invoice->scheme?->name ?? '-' }}<br>
                Mitra / TUK: {{ $invoice->mitra?->name ?? '-' }} / {{ $invoice->tuk?->name ?? '-' }}
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 5%;">No.</th>
                <th>Deskripsi</th>
                <th style="width: 10%;" class="text-end">Qty</th>
                <th style="width: 18%;" class="text-end">Harga Satuan</th>
                <th style="width: 18%;" class="text-end">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($invoice->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        {{ $item->description }}
                        @if (! empty($item->metadata['snapshot_amount']))
                            <div class="muted" style="font-size: 10px;">
                                Snapshot tarif Rp{{ number_format((float) $item->metadata['snapshot_amount'], 0, ',', '.') }}
                                (efektif {{ $item->metadata['snapshot_effective_from'] ?? '-' }} s.d. {{ $item->metadata['snapshot_effective_until'] ?? 'seterusnya' }})
                            </div>
                        @endif
                    </td>
                    <td class="text-end">{{ (float) $item->quantity }}</td>
                    <td class="text-end">Rp{{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-end">Rp{{ number_format((float) $item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">Tidak ada item.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="row">
        <tr>
            <td style="width: 55%;"></td>
            <td style="width: 45%;">
                <table style="width: 100%;">
                    <tr><td>Subtotal</td><td class="text-end">Rp{{ number_format((float) $invoice->subtotal, 0, ',', '.') }}</td></tr>
                    <tr><td>Diskon</td><td class="text-end">- Rp{{ number_format((float) $invoice->discount_amount, 0, ',', '.') }}</td></tr>
                    <tr><td>Biaya Tambahan</td><td class="text-end">Rp{{ number_format((float) $invoice->additional_fee, 0, ',', '.') }}</td></tr>
                    <tr class="total"><td>Total</td><td class="text-end">Rp{{ number_format((float) $invoice->total_amount, 0, ',', '.') }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="note">
        <strong>Instruksi Pembayaran</strong><br>
        @if ($settings->bank_name || $settings->bank_account_number)
            Bank: {{ $settings->bank_name ?: '-' }}<br>
            Atas Nama: {{ $settings->bank_account_name ?: '-' }}<br>
            Nomor Rekening: {{ $settings->bank_account_number ?: '-' }}<br>
        @else
            Rekening tujuan belum diatur oleh Admin LSP.<br>
        @endif
        {{ $settings->payment_instructions ?: 'Cantumkan nomor invoice pada berita transfer.' }}
    </div>

    @if ($invoice->notes)
        <p class="muted"><strong>Catatan:</strong> {{ $invoice->notes }}</p>
    @endif

    <p class="muted" style="margin-top: 20px; font-size: 10px;">
        Invoice ini dibuat otomatis oleh SIM-SERTI KOMSINDO. Pembayaran tidak mengubah keputusan kompetensi.
        Status pembayaran hanya sah setelah diverifikasi Admin LSP.
    </p>
</body>
</html>
