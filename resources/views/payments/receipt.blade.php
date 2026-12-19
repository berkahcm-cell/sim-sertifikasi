<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Pembayaran {{ $payment->payment_number }}</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; color: #111; margin: 24px; }
        h1 { font-size: 17px; margin: 0 0 4px; }
        .muted { color: #555; }
        .header { border-bottom: 2px solid #1e3a8a; padding-bottom: 10px; margin-bottom: 16px; }
        table.meta { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.meta td { padding: 4px 0; vertical-align: top; }
        .total { font-size: 13px; font-weight: bold; }
        .note { margin-top: 18px; padding: 10px; border: 1px solid #ddd; background: #fafafa; }
    </style>
</head>
<body>
    <div class="header">
        <h1>BUKTI PEMBAYARAN {{ $payment->payment_number }}</h1>
        <div class="muted">{{ config('sim_serti.organization', 'LSP Komsindo') }} &middot; SIM-SERTI KOMSINDO</div>
        <div class="muted">Dicetak {{ $generatedAt->format('d-m-Y H:i') }} WIB</div>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 50%;">
                <strong>Pembayar:</strong><br>
                {{ $payment->applicant?->name ?? '-' }}<br>
                @if ($payment->applicant?->email){{ $payment->applicant->email }}<br>@endif
                No. Pendaftaran: {{ $payment->registration?->registration_number ?? '-' }}
            </td>
            <td style="width: 50%;">
                <strong>Detail:</strong><br>
                Invoice: {{ $payment->invoice?->invoice_number ?? '-' }}<br>
                Skema: {{ $payment->invoice?->scheme?->name ?? '-' }}<br>
                Status: {{ $payment->payment_status?->label() ?? '-' }}<br>
                Tanggal Bayar: {{ $payment->payment_date?->format('d-m-Y') ?? '-' }}<br>
                Metode: {{ $payment->payment_method?->label() ?? '-' }}
            </td>
        </tr>
    </table>

    <table style="width: 100%; border-collapse: collapse; margin-bottom: 14px;">
        <tr style="border-top: 1px solid #ccc; border-bottom: 1px solid #ccc;">
            <td style="padding: 8px 0;">Nominal Pembayaran</td>
            <td class="total" style="padding: 8px 0; text-align: right;">Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0;">Kanal</td>
            <td style="padding: 6px 0; text-align: right;">{{ $payment->payment_channel ?: '-' }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0;">Referensi Transaksi</td>
            <td style="padding: 6px 0; text-align: right;">{{ $payment->transaction_reference ?: '-' }}</td>
        </tr>
        <tr>
            <td style="padding: 6px 0;">Diverifikasi Oleh</td>
            <td style="padding: 6px 0; text-align: right;">{{ $payment->verifier?->name ?? '-' }} {{ $payment->verified_at ? '('.$payment->verified_at->format('d-m-Y H:i').')' : '' }}</td>
        </tr>
    </table>

    <div class="note">
        Bukti ini sah sebagai catatan pembayaran pada SIM-SERTI KOMSINDO.
        Pembayaran tidak mengubah keputusan kompetensi. Status pembayaran hanya sah setelah diverifikasi Admin LSP.
    </div>
</body>
</html>
