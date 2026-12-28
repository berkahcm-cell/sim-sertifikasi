@extends('layouts.app')

@section('title', 'Kelola Panduan Asesi')

@section('page-header')
    <x-page-header title="Panduan Asesi" subtitle="Kelola panduan, daftar isi, PDF, video, dan status publikasi panduan portal publik.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Portal Publik', 'url' => route('admin.public-portal.dashboard')],
                ['label' => 'Panduan Asesi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.public-portal.guides.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Panduan</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <x-flash />
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Panduan</span>
            <span class="badge text-bg-light fw-normal">{{ $guides->total() }} panduan</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th>Urutan</th>
                        <th>Judul</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Publikasi</th>
                        <th>Media</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($guides as $guide)
                        <tr>
                            <td class="small">{{ $guide->sort_order }}</td>
                            <td>
                                <div class="fw-semibold small">{{ $guide->title }}</div>
                                <div class="small text-muted font-monospace">{{ $guide->slug }}</div>
                            </td>
                            <td class="small">{{ $guide->category ?: '-' }}</td>
                            <td><span class="badge text-bg-{{ $guide->publicationBadgeClass() }}">{{ $guide->publicationLabel() }}</span></td>
                            <td class="small text-nowrap">{{ $guide->published_at?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="small">
                                @if ($guide->pdf_path)<span class="badge text-bg-danger">PDF</span>@endif
                                @if ($guide->video_url)<span class="badge text-bg-info">Video</span>@endif
                                @if (! $guide->pdf_path && ! $guide->video_url)<span class="text-muted">-</span>@endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.public-portal.guides.edit', $guide) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i></a>
                                @if ($guide->isPubliclyVisible())
                                    <form method="POST" action="{{ route('admin.public-portal.guides.unpublish', $guide) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning" title="Tarik publikasi"><i class="bi bi-eye-slash"></i></button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.public-portal.guides.publish', $guide) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success" title="Publikasikan"><i class="bi bi-send-check"></i></button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.public-portal.guides.destroy', $guide) }}" class="d-inline" onsubmit="return confirm('Hapus panduan ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">Belum ada panduan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $guides->links() }}</div>
    </div>
@endsection
