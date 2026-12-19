@extends('layouts.app')

@section('title', 'Pusat Notifikasi')

@section('page-header')
    <x-page-header title="Pusat Notifikasi" :subtitle="'Notifikasi internal untuk perubahan status penting. '.$unreadCount.' belum dibaca.'">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Notifikasi'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('notifications.preferences.edit') }}" class="btn btn-outline-secondary"><i class="bi bi-gear me-1"></i> Preferensi</a>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button class="btn btn-primary"><i class="bi bi-check2-all me-1"></i> Tandai Semua Dibaca</button>
            </form>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="card sim-card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="category" class="form-select">
                        <option value="">Semua</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ ucfirst($category) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Status Baca</label>
                    <select name="status" class="form-select">
                        <option value="">Semua</option>
                        <option value="unread" @selected(($filters['status'] ?? '') === 'unread')>Belum Dibaca</option>
                        <option value="read" @selected(($filters['status'] ?? '') === 'read')>Sudah Dibaca</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-fill">Filter</button>
                    <a href="{{ route('notifications.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></a>
                </div>
            </form>
        </div>
    </div>

    <div class="card sim-card">
        <div class="list-group list-group-flush">
            @forelse ($notifications as $notification)
                <div class="list-group-item d-flex justify-content-between align-items-start gap-3 {{ $notification->isUnread() ? 'bg-light' : '' }}">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2">
                            @if ($notification->isUnread())
                                <span class="badge text-bg-primary">Baru</span>
                            @endif
                            <span class="badge text-bg-light">{{ ucfirst($notification->category ?? 'general') }}</span>
                            <span class="small text-muted">{{ $notification->created_at?->format('d-m-Y H:i') }}</span>
                        </div>
                        <div class="fw-semibold mt-1">{{ $notification->title }}</div>
                        <div class="small text-muted">{{ $notification->message }}</div>
                    </div>
                    <div class="text-end">
                        @if ($notification->isUnread())
                            <form method="POST" action="{{ route('notifications.read', $notification) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-primary"><i class="bi bi-envelope-open me-1"></i> Buka</button>
                            </form>
                        @elseif ($notification->url)
                            <a href="{{ $notification->url }}" class="btn btn-sm btn-outline-secondary">Buka</a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="list-group-item text-center text-muted py-5">Belum ada notifikasi.</div>
            @endforelse
        </div>
        @if ($notifications->hasPages())
            <div class="card-footer">{{ $notifications->links() }}</div>
        @endif
    </div>
@endsection
