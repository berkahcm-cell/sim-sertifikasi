@extends('layouts.app')

@section('title', 'Kelola Pengumuman')

@section('page-header')
    <x-page-header title="Pengumuman Portal Publik" subtitle="Kelola pengumuman resmi, jadwal tayang, masa kedaluwarsa, dan status publikasi.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Portal Publik', 'url' => route('admin.public-portal.dashboard')],
                ['label' => 'Pengumuman'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.public-portal.announcements.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Pengumuman</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <x-flash />
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Pengumuman</span>
            <span class="badge text-bg-light fw-normal">{{ $announcements->total() }} pengumuman</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th>Judul</th>
                        <th>Penting</th>
                        <th>Status</th>
                        <th>Publikasi</th>
                        <th>Kedaluwarsa</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($announcements as $announcement)
                        <tr>
                            <td>
                                <div class="fw-semibold small">{{ $announcement->title }}</div>
                                <div class="small text-muted font-monospace">{{ $announcement->slug }}</div>
                            </td>
                            <td>@if ($announcement->is_featured)<span class="badge text-bg-warning">Penting</span>@else<span class="text-muted small">-</span>@endif</td>
                            <td><span class="badge text-bg-{{ $announcement->publicationBadgeClass() }}">{{ $announcement->publicationLabel() }}</span></td>
                            <td class="small text-nowrap">{{ $announcement->published_at?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="small text-nowrap">{{ $announcement->expires_at?->format('d-m-Y H:i') ?? 'Tidak ada' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.public-portal.announcements.edit', $announcement) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i></a>
                                @if ($announcement->isPubliclyVisible())
                                    <form method="POST" action="{{ route('admin.public-portal.announcements.unpublish', $announcement) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning" title="Tarik publikasi"><i class="bi bi-eye-slash"></i></button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.public-portal.announcements.publish', $announcement) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success" title="Publikasikan"><i class="bi bi-send-check"></i></button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.public-portal.announcements.destroy', $announcement) }}" class="d-inline" onsubmit="return confirm('Hapus pengumuman ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada pengumuman.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $announcements->links() }}</div>
    </div>
@endsection
