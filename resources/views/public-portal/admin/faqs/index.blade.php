@extends('layouts.app')

@section('title', 'Kelola FAQ')

@section('page-header')
    <x-page-header title="FAQ Portal Publik" subtitle="Kelola pertanyaan yang sering diajukan beserta status publikasinya.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Portal Publik', 'url' => route('admin.public-portal.dashboard')],
                ['label' => 'FAQ'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.public-portal.faqs.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i> Tambah FAQ</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <x-flash />
    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar FAQ</span>
            <span class="badge text-bg-light fw-normal">{{ $faqs->total() }} FAQ</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 sim-table">
                <thead>
                    <tr>
                        <th>Urutan</th>
                        <th>Pertanyaan</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Publikasi</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($faqs as $faq)
                        <tr>
                            <td class="small">{{ $faq->sort_order }}</td>
                            <td>
                                <div class="fw-semibold small">{{ $faq->question }}</div>
                                <div class="small text-muted">{{ \Illuminate\Support\Str::limit($faq->answer, 120) }}</div>
                            </td>
                            <td class="small">{{ $faq->category ?: '-' }}</td>
                            <td><span class="badge text-bg-{{ $faq->publicationBadgeClass() }}">{{ $faq->publicationLabel() }}</span></td>
                            <td class="small text-nowrap">{{ $faq->published_at?->format('d-m-Y H:i') ?? '-' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.public-portal.faqs.edit', $faq) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil-square"></i></a>
                                @if ($faq->isPubliclyVisible())
                                    <form method="POST" action="{{ route('admin.public-portal.faqs.unpublish', $faq) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-warning" title="Tarik publikasi"><i class="bi bi-eye-slash"></i></button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.public-portal.faqs.publish', $faq) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success" title="Publikasikan"><i class="bi bi-send-check"></i></button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('admin.public-portal.faqs.destroy', $faq) }}" class="d-inline" onsubmit="return confirm('Hapus FAQ ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada FAQ.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $faqs->links() }}</div>
    </div>
@endsection
