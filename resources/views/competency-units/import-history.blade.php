@extends('layouts.app')

@section('title', 'Riwayat Import Unit Kompetensi')

@section('page-header')
    <x-page-header title="Riwayat Import Unit Kompetensi" subtitle="Catatan audit setiap import yang berhasil disimpan.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Unit Kompetensi', 'url' => route('competency-units.index')],
                ['label' => 'Import', 'url' => route('competency-units.import')],
                ['label' => 'Riwayat'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Riwayat Import</span>
            <span class="badge text-bg-light fw-normal">{{ $history->total() }} catatan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Waktu</th><th>Aktor</th><th>Ringkasan</th><th>Berkas</th><th class="text-center">Unit</th><th class="text-center">Elemen</th><th class="text-center">KUK</th></tr></thead>
                <tbody>
                    @forelse ($history as $entry)
                        <tr>
                            <td class="small text-muted text-nowrap">{{ $entry->created_at?->format('d-m-Y H:i') }}</td>
                            <td class="small">{{ $entry->actor_name ?: 'Sistem' }}</td>
                            <td class="small">{{ $entry->summary }}</td>
                            <td class="small font-monospace">{{ $entry->new_values['file_name'] ?? '-' }}</td>
                            <td class="small text-center">{{ $entry->new_values['units'] ?? '-' }}</td>
                            <td class="small text-center">{{ $entry->new_values['elements'] ?? '-' }}</td>
                            <td class="small text-center">{{ $entry->new_values['criteria'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-5">Belum ada riwayat import.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($history->hasPages())
            <div class="card-footer bg-white">{{ $history->links() }}</div>
        @endif
    </div>
@endsection
