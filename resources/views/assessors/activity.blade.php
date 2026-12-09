@extends('layouts.app')

@section('title', 'Riwayat Aktivitas Asesor')

@section('page-header')
    <x-page-header title="Riwayat Aktivitas Asesor" :subtitle="'Jejak audit untuk '.$assessor->displayName().'.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Manajemen Asesor', 'url' => route('assessors.index')],
                ['label' => $assessor->name, 'url' => route('assessors.show', $assessor)],
                ['label' => 'Riwayat Aktivitas'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('assessors.show', $assessor) }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Audit Log Asesor</span>
            <span class="badge text-bg-light fw-normal">{{ $activities->total() }} catatan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th scope="col">Waktu</th>
                        <th scope="col">Aksi</th>
                        <th scope="col">Aktor</th>
                        <th scope="col">Ringkasan</th>
                        <th scope="col">Perubahan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $activity)
                        <tr>
                            <td class="small text-muted text-nowrap">{{ $activity->created_at?->format('d-m-Y H:i') }}</td>
                            <td><span class="badge sim-badge-soft rounded-pill font-monospace">{{ $activity->action }}</span></td>
                            <td class="small">{{ $activity->actor_name ?: 'Sistem' }}</td>
                            <td class="small">{{ $activity->summary }}</td>
                            <td class="small text-muted">
                                @if ($activity->old_values || $activity->new_values)
                                    <details>
                                        <summary class="text-primary" role="button">Lihat data</summary>
                                        <div class="mt-1">
                                            @if ($activity->old_values)
                                                <div><span class="fw-semibold">Sebelum:</span> <code>{{ json_encode($activity->old_values, JSON_UNESCAPED_UNICODE) }}</code></div>
                                            @endif
                                            @if ($activity->new_values)
                                                <div><span class="fw-semibold">Sesudah:</span> <code>{{ json_encode($activity->new_values, JSON_UNESCAPED_UNICODE) }}</code></div>
                                            @endif
                                        </div>
                                    </details>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-5">
                                <i class="bi bi-clock-history fs-2 d-block mb-2"></i>
                                Riwayat aktivitas belum tersedia.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($activities->hasPages())
            <div class="card-footer bg-white">
                {{ $activities->links() }}
            </div>
        @endif
    </div>
@endsection
