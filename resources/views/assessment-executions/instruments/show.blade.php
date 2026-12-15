@extends('layouts.app')

@section('title', 'Detail Instrumen Asesmen')

@section('page-header')
    <x-page-header :title="$instrument->title" :subtitle="$instrument->code.' · '.($instrument->scheme?->name ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Instrumen Asesmen', 'url' => route('assessment-instruments.index')],
                ['label' => $instrument->code],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            @if ($canManage)
                <a href="{{ route('assessment-instruments.edit', $instrument) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i> Ubah</a>
                <form method="POST" action="{{ route('assessment-instruments.archive', $instrument) }}" onsubmit="return confirm('Arsipkan instrumen ini?')">
                    @csrf
                    <button class="btn btn-outline-danger"><i class="bi bi-archive me-1"></i> Arsipkan</button>
                </form>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card sim-card mb-3">
        <div class="card-body row g-3 small">
            <div class="col-md-3"><div class="text-muted">Jenis</div><div class="fw-semibold">{{ $instrument->typeLabel() }}</div></div>
            <div class="col-md-3"><div class="text-muted">Versi</div><div class="fw-semibold">{{ $instrument->version }}</div></div>
            <div class="col-md-3"><div class="text-muted">Status</div><div class="fw-semibold">{{ $instrument->status?->label() ?? '-' }}</div></div>
            <div class="col-md-3"><div class="text-muted">Versi Skema</div><div class="fw-semibold">{{ $instrument->schemeVersion?->version ?? 'Semua versi' }}</div></div>
            <div class="col-md-3"><div class="text-muted">Efektif</div><div class="fw-semibold">{{ $instrument->effective_date?->format('d-m-Y') ?? '-' }}</div></div>
            <div class="col-md-3"><div class="text-muted">Berakhir</div><div class="fw-semibold">{{ $instrument->expired_date?->format('d-m-Y') ?? '-' }}</div></div>
            <div class="col-12"><div class="text-muted">Deskripsi</div><div>{{ $instrument->description ?: '-' }}</div></div>
        </div>
    </div>

    @foreach ($instrument->sections as $section)
        <div class="card sim-card mb-3">
            <div class="card-header d-flex justify-content-between">
                <span>{{ $loop->iteration }}. {{ $section->title }}</span>
                <span class="badge text-bg-{{ $section->is_required ? 'primary' : 'secondary' }}">{{ $section->is_required ? 'Wajib' : 'Opsional' }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th style="width: 80px">Kode</th><th>Pertanyaan</th><th>Tipe</th><th>KUK terkait</th></tr></thead>
                    <tbody>
                        @forelse ($section->items as $item)
                            <tr class="small">
                                <td class="font-monospace">{{ $item->item_code }}</td>
                                <td>{{ $item->question }}@if ($item->instruction)<div class="text-muted">{{ $item->instruction }}</div>@endif</td>
                                <td>{{ $item->response_type?->label() ?? '-' }}</td>
                                <td>{{ $item->performanceCriterion?->criterion ?? $item->performanceCriterion?->description ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada butir.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
@endsection
