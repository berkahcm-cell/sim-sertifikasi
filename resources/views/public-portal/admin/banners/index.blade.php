@extends('layouts.app')

@section('title', 'Kelola Banner')

@section('page-header')
    <x-page-header title="Banner Portal Publik" subtitle="Kelola banner beranda beserta jadwal tayang dan status publikasinya.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Portal Publik', 'url' => route('admin.public-portal.dashboard')],
                ['label' => 'Banner'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.public-portal.banners.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah Banner</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <x-flash />
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Banner</span>
            <span class="badge text-bg-light fw-normal">{{ $banners->total() }} banner</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th>Urutan</th>
                        <th>Judul</th>
                        <th>Tayang</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($banners as $banner)
                        <tr>
                            <td class="small">{{ $banner->sort_order }}</td>
                            <td>
                                <div class="fw-semibold small">{{ $banner->title }}</div>
                                @if ($banner->subtitle)<div class="small text-muted">{{ $banner->subtitle }}</div>@endif
                            </td>
                            <td class="small text-nowrap">
                                {{ $banner->starts_at?->format('d-m-Y H:i') ?? 'Sekarang' }}
                                <br>s.d. {{ $banner->ends_at?->format('d-m-Y H:i') ?? 'Tanpa batas' }}
                            </td>
                            <td><span class="badge text-bg-{{ $banner->publicationBadgeClass() }}">{{ $banner->publicationLabel() }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.public-portal.banners.edit', $banner) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i></a>
                                @if ($banner->isPubliclyVisible())
                                    <form method="POST" action="{{ route('admin.public-portal.banners.unpublish', $banner) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning" title="Tarik publikasi"><i class="bi bi-eye-slash"></i></button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.public-portal.banners.publish', $banner) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success" title="Publikasikan"><i class="bi bi-send-check"></i></button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.public-portal.banners.destroy', $banner) }}" class="d-inline" onsubmit="return confirm('Hapus banner ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada banner.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $banners->links() }}</div>
    </div>
@endsection
