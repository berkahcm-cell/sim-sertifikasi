@extends('layouts.app')

@section('title', 'Progress Sertifikasi')

@section('page-header')
    <x-page-header title="Progress Sertifikasi" subtitle="Indikator progres sertifikasi berdasarkan data aktual pendaftaran, APL, penjadwalan, asesmen, keputusan, dan sertifikat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'WhatsApp', 'url' => route('whatsapp.dashboard')],
                ['label' => 'Progress Sertifikasi'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('whatsapp._nav')

    <div class="alert alert-light border small">
        <i class="bi bi-info-circle me-1"></i>
        Progress tidak disimpan sebagai status manual. Setiap indikator dihitung dari modul terkait. APL-02 berstatus diterima dan rekomendasi asesor bukan keputusan kompetensi final.
    </div>

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('whatsapp.progress.index') }}" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label for="progress_search" class="form-label small fw-semibold mb-1">Cari Asesi / Nomor Pendaftaran</label>
                    <input type="text" id="progress_search" name="search" value="{{ $filters['search'] ?? '' }}" maxlength="150" class="form-control form-control-sm">
                </div>
                <div class="col-md-2">
                    <label for="progress_status" class="form-label small fw-semibold mb-1">Status Pendaftaran</label>
                    <select id="progress_status" name="status" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach ($statusOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="progress_scheme" class="form-label small fw-semibold mb-1">Skema</label>
                    <select id="progress_scheme" name="scheme_id" class="form-select form-select-sm">
                        <option value="">Semua Skema</option>
                        @foreach ($schemeOptions as $value => $label)
                            <option value="{{ $value }}" @selected((string) ($filters['scheme_id'] ?? '') === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="progress_tuk" class="form-label small fw-semibold mb-1">TUK</label>
                    <select id="progress_tuk" name="tuk_id" class="form-select form-select-sm">
                        <option value="">Semua TUK</option>
                        @foreach ($tukOptions as $value => $label)
                            <option value="{{ $value }}" @selected((string) ($filters['tuk_id'] ?? '') === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-12 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                    <a href="{{ route('whatsapp.progress.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Asesi / Pendaftaran</th>
                        <th>Skema / TUK</th>
                        <th>Status Pendaftaran</th>
                        <th style="min-width: 220px;">Progress</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($registrations as $registration)
                        @php $itemProgress = $progressMap[$registration->id] ?? null; @endphp
                        <tr>
                            <td class="small">
                                <div class="fw-semibold">{{ $registration->applicant?->name ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $registration->displayNumber() }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $registration->scheme?->name ?? '-' }}</div>
                                <div class="text-muted">{{ $registration->tuk?->name ?? '-' }}</div>
                            </td>
                            <td><x-registration-status :status="$registration->status" /></td>
                            <td>
                                @if ($itemProgress)
                                    <div class="d-flex justify-content-between small mb-1">
                                        <span class="fw-semibold">{{ $itemProgress['percent'] }}%</span>
                                        <span class="text-muted">{{ $itemProgress['current_step'] }}</span>
                                    </div>
                                    <div class="progress" style="height: .5rem;">
                                        <div class="progress-bar" style="width: {{ $itemProgress['percent'] }}%"></div>
                                    </div>
                                    <div class="small text-muted mt-1">{{ $itemProgress['completed'] }}/{{ $itemProgress['total'] }} tahap selesai</div>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('whatsapp.progress.show', $registration) }}" class="btn btn-outline-primary btn-sm">Detail Progress</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted small py-4">Tidak ada pendaftaran sesuai filter dan lingkup akses Anda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($registrations->hasPages())
            <div class="card-footer">{{ $registrations->links() }}</div>
        @endif
    </div>
@endsection
