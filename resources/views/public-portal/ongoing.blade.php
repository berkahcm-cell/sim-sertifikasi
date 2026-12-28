@extends('layouts.public')

@section('title', 'Uji Sedang Berlangsung')

@section('content')
    <section class="portal-hero py-5">
        <div class="container py-2">
            <h1 class="h2 fw-bold mb-2">Uji Sedang Berlangsung</h1>
            <p class="mb-0 opacity-75">Informasi pelaksanaan asesmen hari ini dan yang sedang berlangsung, tanpa data pribadi Asesi maupun hasil individual.</p>
        </div>
    </section>

    <section class="py-4 py-lg-5">
        <div class="container">
            @if (! $enabled)
                <div class="alert alert-light border text-center py-5">
                    <i class="bi bi-eye-slash fs-2 d-block text-muted mb-2"></i>
                    <div class="fw-semibold">Informasi uji berlangsung sedang tidak ditampilkan</div>
                    <div class="small text-muted">Pengelola LSP menonaktifkan publikasi informasi ini melalui pengaturan portal publik.</div>
                </div>
            @else
                <div class="row g-3 mb-4">
                    @foreach ($labels as $label)
                        <div class="col-6 col-lg">
                            <div class="portal-stat portal-status-strip h-100">
                                <div class="small text-muted">{{ $label }}</div>
                                <div class="fs-4 fw-bold">{{ $summary[$label] ?? 0 }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="portal-card p-3 p-lg-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <h2 class="h5 fw-bold mb-0">Daftar Pelaksanaan</h2>
                        @isset($updated_at)
                            <span class="small text-muted"><i class="bi bi-clock-history me-1"></i>Diperbarui {{ $updated_at->format('d-m-Y H:i') }} WIB</span>
                        @endisset
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="small text-muted">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Skema</th>
                                    <th>TUK</th>
                                    <th>Waktu</th>
                                    <th>Status</th>
                                    <th>Asesor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($items as $item)
                                    <tr>
                                        <td class="text-nowrap small">{{ $item['assessment_date'] ? \Illuminate\Support\Carbon::parse($item['assessment_date'])->locale('id')->translatedFormat('d M Y') : '-' }}</td>
                                        <td>
                                            <div class="fw-semibold small">{{ $item['scheme_name'] }}</div>
                                            <div class="small text-muted font-monospace">{{ $item['scheme_code'] }}</div>
                                        </td>
                                        <td class="small">
                                            {{ $item['tuk_name'] ?? '-' }}
                                            @if ($item['tuk_city'])<div class="text-muted">{{ $item['tuk_city'] }}</div>@endif
                                            @if ($item['mitra_name'])<div class="text-muted">Mitra: {{ $item['mitra_name'] }}</div>@endif
                                        </td>
                                        <td class="small text-nowrap">{{ $item['start_time'] }} - {{ $item['end_time'] }}</td>
                                        <td>
                                            <span class="badge {{ match ($item['status']) {
                                                'Sedang berlangsung' => 'text-bg-primary',
                                                'Selesai' => 'text-bg-success',
                                                'Ditunda' => 'text-bg-warning',
                                                'Dibatalkan' => 'text-bg-danger',
                                                default => 'text-bg-secondary',
                                            } }}">{{ $item['status'] }}</span>
                                        </td>
                                        <td class="small">
                                            @if (! empty($item['assessor_names']))
                                                {{ implode(', ', $item['assessor_names']) }}
                                            @else
                                                <span class="text-muted">Tidak ditampilkan</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="bi bi-clipboard-x fs-3 d-block mb-2"></i>
                                            Tidak ada pelaksanaan asesmen yang dijadwalkan hari ini.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="small text-muted mt-3">
                        <i class="bi bi-shield-lock me-1"></i> Portal tidak menampilkan nama peserta, NIK, hasil asesmen individual, atau dokumen pribadi.
                        Nama asesor hanya ditampilkan bila telah diizinkan untuk publik.
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
