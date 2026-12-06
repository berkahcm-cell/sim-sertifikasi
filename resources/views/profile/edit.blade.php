@extends('layouts.app')

@section('title', 'Ubah Profil')

@section('page-header')
    <x-page-header title="Ubah Profil" subtitle="Perbarui identitas, kontak, dan foto profil Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Profil Saya', 'url' => route('profile.show')],
                ['label' => 'Ubah'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card sim-card h-100">
                <div class="card-header">Data Profil</div>
                <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-3 mb-4">
                            <x-user-avatar :user="$user" size="4rem" />
                            <div class="flex-grow-1">
                                <label for="photo" class="form-label fw-semibold mb-1">Foto profil</label>
                                <input type="file" class="form-control @error('photo') is-invalid @enderror" id="photo"
                                       name="photo" accept="image/jpeg,image/png,image/webp">
                                @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">JPG, PNG, atau WEBP. Maksimal 2 MB.</div>
                                @if ($user->photo_path)
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" type="checkbox" value="1" id="remove_photo" name="remove_photo">
                                        <label class="form-check-label small" for="remove_photo">Hapus foto saat ini</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold">Nama lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                                   value="{{ old('name', $user->name) }}" required maxlength="150">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email"
                                   value="{{ old('email', $user->email) }}" required maxlength="150">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Jika email diubah, status verifikasi akan direset sampai email baru diverifikasi.</div>
                        </div>

                        <div class="mb-0">
                            <label for="phone" class="form-label fw-semibold">Nomor telepon</label>
                            <input type="text" class="form-control @error('phone') is-invalid @enderror" id="phone" name="phone"
                                   value="{{ old('phone', $user->phone) }}" maxlength="30">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-end gap-2">
                        <a href="{{ route('profile.show') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Profil</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card sim-card" id="password">
                <div class="card-header">Ubah Password</div>
                <form method="POST" action="{{ route('profile.password.update') }}" novalidate>
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        <div class="mb-3">
                            <label for="current_password" class="form-label fw-semibold">Password saat ini <span class="text-danger">*</span></label>
                            <input type="password" class="form-control @error('current_password') is-invalid @enderror"
                                   id="current_password" name="current_password" required autocomplete="current-password">
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label fw-semibold">Password baru <span class="text-danger">*</span></label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror"
                                   id="password" name="password" required autocomplete="new-password">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Minimal 8 karakter, kombinasikan huruf dan angka.</div>
                        </div>
                        <div class="mb-0">
                            <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi password baru <span class="text-danger">*</span></label>
                            <input type="password" class="form-control" id="password_confirmation" name="password_confirmation"
                                   required autocomplete="new-password">
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-key me-1"></i> Perbarui Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
