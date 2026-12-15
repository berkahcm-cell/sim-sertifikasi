@extends('layouts.app')

@section('title', 'Cetak Dokumentasi Pelaksanaan')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h1 class="h4 mb-1">Dokumentasi Pelaksanaan Asesmen</h1>
            <div class="text-muted small">Dokumen internal — <strong>DRAFT</strong>, bukan formulir resmi BNSP/LSP sampai divalidasi.</div>
        </div>
        <button onclick="window.print()" class="btn btn-primary d-print-none"><i class="bi bi-printer me-1"></i> Cetak</button>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body small">
            <div class="row g-2">
                <div class="col-md-6"><strong>Nomor Pelaksanaan:</strong> <span class="font-monospace">{{ $execution->execution_number }}</span></div>
                <div class="col-md-6"><strong>Tanggal Cetak:</strong> {{ $printedAt->format('d-m-Y H:i') }} WIB</div>
                <div class="col-md-6"><strong>Asesi:</strong> {{ $execution->applicant?->name ?? '-' }}</div>
                <div class="col-md-6"><strong>Pendaftaran:</strong> {{ $execution->registration?->registration_number ?? '-' }}</div>
                <div class="col-md-6"><strong>Skema:</strong> {{ $execution->scheme_snapshot['scheme_name'] ?? $execution->scheme?->name ?? '-' }} ({{ $execution->scheme_snapshot['scheme_version'] ?? '-' }})</div>
                <div class="col-md-6"><strong>TUK:</strong> {{ $execution->scheme_snapshot['tuk_name'] ?? $execution->schedule?->tuk?->name ?? '-' }}</div>
                <div class="col-md-6"><strong>Tanggal Asesmen:</strong> {{ $execution->schedule?->assessment_date?->format('d-m-Y') ?? '-' }}</div>
                <div class="col-md-6"><strong>Status Dokumentasi:</strong> {{ $execution->documentation_status?->label() ?? '-' }}</div>
            </div>
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header">Rencana Asesmen</div>
        <div class="card-body small">
            @if ($execution->plan)
                <div><strong>Tujuan:</strong> {{ $execution->plan->objectives }}</div>
                <div><strong>Lingkup:</strong> {{ $execution->plan->scope }}</div>
                <div><strong>Metode:</strong> {{ implode(', ', $execution->plan->methods ?? []) }}</div>
                <div><strong>Instrumen:</strong> {{ $execution->plan->instruments ?: '-' }}</div>
                <div><strong>Lokasi:</strong> {{ $execution->plan->location ?: '-' }}</div>
                <div><strong>Catatan:</strong> {{ $execution->plan->notes ?: '-' }}</div>
            @else
                <span class="text-muted">Belum disusun.</span>
            @endif
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header">Instrumen Asesmen</div>
        <div class="card-body small">
            @forelse ($execution->executionInstruments as $executionInstrument)
                @php($snapshot = $executionInstrument->instrument_snapshot)
                @php($responses = $executionInstrument->responses->keyBy('assessment_instrument_item_id'))
                <div class="mb-3">
                    <div class="fw-semibold">{{ $snapshot['title'] ?? '-' }} (v{{ $snapshot['version'] ?? '-' }})</div>
                    @foreach (($snapshot['sections'] ?? []) as $section)
                        <div class="mt-1"><em>{{ $section['title'] }}</em></div>
                        @foreach (($section['items'] ?? []) as $item)
                            @php($response = $responses->get($item['id']))
                            @php($answer = is_array($response?->response_value ?? null) ? implode(', ', $response->response_value) : $response?->response_value)
                            <div>{{ $item['item_code'] }}. {{ $item['question'] }} — <strong>{{ $answer ?: 'Belum diisi' }}</strong></div>
                        @endforeach
                    @endforeach
                </div>
            @empty
                <span class="text-muted">Belum ada instrumen.</span>
            @endforelse
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header">Rekap Unit Kompetensi dan KUK</div>
        <div class="card-body small">
            @forelse ($execution->criteria->groupBy('competency_unit_id') as $criteria)
                <div class="fw-semibold">{{ $criteria->first()->unit?->code }} · {{ $criteria->first()->unit?->title }}</div>
                @foreach ($criteria as $criterion)
                    <div>{{ $criterion->element?->code }} · {{ $criterion->performanceCriterion?->criterion ?? $criterion->performanceCriterion?->description }} — <strong>{{ $criterion->assessment_status?->label() }}</strong></div>
                @endforeach
            @empty
                <span class="text-muted">Belum ada KUK.</span>
            @endforelse
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header">Daftar Bukti Asesmen</div>
        <div class="card-body small">
            @forelse ($execution->evidences as $evidence)
                <div>{{ $evidence->evidence_number }} · {{ $evidence->title }} ({{ $evidence->evidence_type?->label() ?? '-' }})</div>
            @empty
                <span class="text-muted">Belum ada bukti.</span>
            @endforelse
        </div>
    </div>

    <div class="card sim-card mb-3">
        <div class="card-header">Catatan Observasi</div>
        <div class="card-body small">
            @forelse ($execution->observations as $observation)
                <div>{{ $observation->observed_at?->format('d-m-Y H:i') }} · {{ $observation->method?->label() }} · {{ $observation->activity ?: '-' }}</div>
            @empty
                <span class="text-muted">Belum ada catatan observasi.</span>
            @endforelse
        </div>
    </div>

    <div class="card sim-card">
        <div class="card-header">Catatan Pelaksanaan</div>
        <div class="card-body small">{{ $execution->execution_notes ?: 'Belum ada catatan.' }}</div>
    </div>

    <style>
        @media print {
            .d-print-none, nav, header, footer, aside { display: none !important; }
            .card { border: 1px solid #ccc !important; box-shadow: none !important; }
        }
    </style>
@endsection
