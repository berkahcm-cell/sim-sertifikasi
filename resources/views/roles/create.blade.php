@extends('layouts.app')

@section('title', 'Tambah Role')

@section('page-header')
    <x-page-header title="Tambah Role" subtitle="Buat role kustom dan tentukan kewenangannya pada langkah berikutnya.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Role & Permission', 'url' => route('roles.index')],
                ['label' => 'Tambah Role'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card sim-card">
                <div class="card-header">Informasi Role</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('roles.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Nama role <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                   value="{{ old('name') }}" required maxlength="50" placeholder="contoh: koordinator_asesmen">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Gunakan huruf kecil, angka, dan garis bawah. Nama role tidak dapat diubah menjadi role inti.</div>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i> Simpan Role</button>
                            <a href="{{ route('roles.index') }}" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-body">
                    <h2 class="h6 fw-bold"><i class="bi bi-info-circle me-1 text-primary"></i> Catatan</h2>
                    <p class="small text-muted mb-2">
                        Role baru tidak otomatis memiliki permission. Setelah disimpan, buka halaman
                        <strong>Atur Permission</strong> untuk memilih kewenangan yang sesuai.
                    </p>
                    <p class="small text-muted mb-0">
                        Role inti sistem (Superadmin, Admin LSP, Direktur, Admin Mitra, Admin TUK, Asesor, Asesi)
                        dilindungi dan tidak dapat dihapus.
                    </p>
                </div>
            </div>
        </div>
    </div>
@endsection
