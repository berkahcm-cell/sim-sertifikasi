@extends('layouts.app')

@section('title', 'Pengaturan Portal Publik')

@section('page-header')
    <x-page-header title="Pengaturan Portal Publik" subtitle="Atur tampilan informasi uji berlangsung dan akses tombol pendaftaran pada portal publik.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Portal Publik', 'url' => route('admin.public-portal.dashboard')],
                ['label' => 'Pengaturan'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    <x-flash />
    <div class="row g-3">
        <div class="col-lg-8">
            <form method="POST" action="{{ route('admin.public-portal.settings.update') }}">
                @csrf
                @method('PUT')
                <div class="card sim-card">
                    <div class="card-header">Sakelar Publikasi</div>
                    <div class="card-body d-grid gap-4">
                        <div>
                            <div class="form-check form-switch">
                                <input type="hidden" name="ongoing_publication" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="ongoing_publication" name="ongoing_publication" value="1" @checked(old('ongoing_publication', $settings['ongoing_publication']))>
                                <label class="form-check-label fw-semibold" for="ongoing_publication">Tampilkan informasi Uji Sedang Berlangsung</label>
                            </div>
                            <div class="form-text">Jika nonaktif, halaman <code>/uji-berlangsung</code> menampilkan pemberitahuan bahwa informasi sedang tidak dipublikasikan.</div>
                        </div>
                        <div>
                            <div class="form-check form-switch">
                                <input type="hidden" name="registration_enabled" value="0">
                                <input class="form-check-input" type="checkbox" role="switch" id="registration_enabled" name="registration_enabled" value="1" @checked(old('registration_enabled', $settings['registration_enabled']))>
                                <label class="form-check-label fw-semibold" for="registration_enabled">Tampilkan tombol pendaftaran menuju <code>/register/asesi</code></label>
                            </div>
                            <div class="form-text">Tombol pendaftaran hanya mengarah ke sistem registrasi Sprint 21A; portal publik tidak memiliki sistem registrasi terpisah.</div>
                        </div>
                    </div>
                    <div class="card-footer bg-white d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Pengaturan</button>
                    </div>
                </div>
            </form>
        </div>
        <div class="col-lg-4">
            <div class="card sim-card">
                <div class="card-header">Keterangan</div>
                <div class="card-body small text-muted">
                    <p>Pengaturan ini disimpan pada tabel <code>system_settings</code> grup <code>public_portal</code> dan setiap perubahan dicatat pada audit log serta riwayat publikasi.</p>
                    <p class="mb-0">Identitas LSP (nama, alamat, kontak, logo) bersumber dari pengaturan aplikasi, bukan diatur di halaman ini.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
