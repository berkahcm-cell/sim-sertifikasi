@extends('layouts.app')

@section('title', 'Publikasi Skema & Jadwal')

@section('page-header')
    <x-page-header title="Publikasi Skema & Jadwal" subtitle="Atur skema dan jadwal asesmen yang ditampilkan pada portal publik beserta kelengkapan informasinya.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Portal Publik', 'url' => route('admin.public-portal.dashboard')],
                ['label' => 'Publikasi'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <x-flash />

    <div class="card sim-card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Publikasi Skema Sertifikasi</span>
            <span class="badge text-bg-light fw-normal">{{ $schemes->total() }} skema</span>
        </div>
        <div class="alert alert-light border-0 rounded-0 small mb-0">
            <i class="bi bi-info-circle me-1"></i> Skema tampil di portal publik hanya jika berstatus aktif, <code>is_active</code> aktif, memiliki <code>published_at</code>, dan belum melewati masa berlaku.
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Skema</th>
                        <th>Status Internal</th>
                        <th>Berlaku S.D.</th>
                        <th>Biaya Publik</th>
                        <th>Dipublikasikan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schemes as $scheme)
                        <tr>
                            <td class="font-monospace small">{{ $scheme->code }}</td>
                            <td class="small fw-semibold">{{ $scheme->name }}</td>
                            <td>
                                <span class="badge text-bg-{{ $scheme->is_active && $scheme->status === \App\Enums\SchemeStatus::Active ? 'success' : 'secondary' }}">
                                    {{ $scheme->is_active ? $scheme->status->label() : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="small text-nowrap">{{ $scheme->effective_until?->format('d-m-Y') ?? 'Tidak ditentukan' }}</td>
                            <td class="small">{{ $scheme->public_certification_fees_count ?? 0 }} biaya</td>
                            <td class="small text-nowrap">
                                @if ($scheme->published_at)
                                    <span class="badge text-bg-success">Terpublikasi</span>
                                    <div class="text-muted">{{ $scheme->published_at->format('d-m-Y H:i') }}</div>
                                @else
                                    <span class="badge text-bg-secondary">Belum</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                @if ($scheme->published_at)
                                    <form method="POST" action="{{ route('admin.public-portal.publications.schemes.unpublish', $scheme) }}" class="d-inline" onsubmit="return confirm('Tarik publikasi skema ini dari portal publik?');">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning"><i class="bi bi-eye-slash me-1"></i>Tarik</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.public-portal.publications.schemes.publish', $scheme) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success" @disabled(! $scheme->is_active || $scheme->status !== \App\Enums\SchemeStatus::Active)><i class="bi bi-send-check me-1"></i>Publikasikan</button>
                                    </form>
                                @endif
                                <a href="{{ route('schemes.show', $scheme) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-box-arrow-up-right"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada skema.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $schemes->links() }}</div>
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Publikasi Jadwal Asesmen</span>
            <span class="badge text-bg-light fw-normal">{{ $schedules->total() }} jadwal</span>
        </div>
        <div class="alert alert-light border-0 rounded-0 small mb-0">
            <i class="bi bi-shield-lock me-1"></i> Jadwal hanya tampil bila publikasi aktif, waktu publikasi tercapai, dan skema terkait telah dipublikasikan. Data peserta dan hasil individual tidak pernah ditampilkan.
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th>Jadwal</th>
                        <th>Skema / TUK</th>
                        <th>Tanggal</th>
                        <th>Status Internal</th>
                        <th>Publikasi &amp; Opsi Tampilan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schedules as $schedule)
                        <tr>
                            <td class="small">
                                <div class="fw-semibold">{{ $schedule->title ?: $schedule->schedule_number }}</div>
                                <div class="text-muted font-monospace">{{ $schedule->schedule_number }}</div>
                            </td>
                            <td class="small">
                                <div>{{ $schedule->scheme?->name ?? $schedule->scheme_name_snapshot ?? '-' }}</div>
                                <div class="text-muted">{{ $schedule->tuk?->name ?? $schedule->tuk_name_snapshot ?? '-' }}</div>
                            </td>
                            <td class="small text-nowrap">
                                {{ $schedule->assessment_date?->format('d-m-Y') ?? '-' }}
                                <div class="text-muted">{{ substr((string) $schedule->start_time, 0, 5) }} - {{ substr((string) $schedule->end_time, 0, 5) }}</div>
                            </td>
                            <td>
                                <span class="badge text-bg-light">{{ $schedule->status->label() }}</span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.public-portal.publications.schedules.update', $schedule) }}">
                                    @csrf
                                    <div class="form-check form-switch mb-1">
                                        <input type="hidden" name="is_public" value="0">
                                        <input class="form-check-input" type="checkbox" role="switch" id="schedule-public-{{ $schedule->id }}" name="is_public" value="1" @checked($schedule->is_public)>
                                        <label class="form-check-label small fw-semibold" for="schedule-public-{{ $schedule->id }}">Tampilkan di portal publik</label>
                                    </div>
                                    <div class="row g-1 mb-1">
                                        <div class="col-md-6">
                                            <input type="datetime-local" name="public_published_at" class="form-control form-control-sm" value="{{ $schedule->public_published_at?->format('Y-m-d\TH:i') }}" title="Waktu publikasi">
                                        </div>
                                        <div class="col-md-6 d-flex flex-wrap gap-2 align-items-center">
                                            <div class="form-check">
                                                <input type="hidden" name="show_schedule_number_public" value="0">
                                                <input class="form-check-input" type="checkbox" id="num-{{ $schedule->id }}" name="show_schedule_number_public" value="1" @checked($schedule->show_schedule_number_public)>
                                                <label class="form-check-label small" for="num-{{ $schedule->id }}">No. jadwal</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="hidden" name="show_mitra_public" value="0">
                                                <input class="form-check-input" type="checkbox" id="mitra-{{ $schedule->id }}" name="show_mitra_public" value="1" @checked($schedule->show_mitra_public)>
                                                <label class="form-check-label small" for="mitra-{{ $schedule->id }}">Mitra</label>
                                            </div>
                                            <div class="form-check">
                                                <input type="hidden" name="show_assessor_public" value="0">
                                                <input class="form-check-input" type="checkbox" id="asesor-{{ $schedule->id }}" name="show_assessor_public" value="1" @checked($schedule->show_assessor_public)>
                                                <label class="form-check-label small" for="asesor-{{ $schedule->id }}">Asesor</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-1 align-items-center">
                                        <button type="submit" class="btn btn-sm btn-outline-primary"><i class="bi bi-save me-1"></i>Simpan</button>
                                        @if ($schedule->is_public && $schedule->public_published_at && $schedule->public_published_at->lte(now('Asia/Jakarta')))
                                            <span class="badge text-bg-success">Tampil</span>
                                        @elseif ($schedule->is_public)
                                            <span class="badge text-bg-info">Terjadwal</span>
                                        @else
                                            <span class="badge text-bg-secondary">Privat</span>
                                        @endif
                                        <a href="{{ route('assessment-schedules.show', $schedule) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-up-right"></i></a>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada jadwal asesmen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $schedules->links() }}</div>
    </div>
@endsection
