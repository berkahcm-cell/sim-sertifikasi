@extends('layouts.app')

@section('title', 'Pengaturan Nomor Pengirim WhatsApp')

@section('page-header')
    <x-page-header title="Pengaturan Nomor Pengirim WhatsApp" subtitle="Nomor pengirim diambil dari sumber resmi di database: users.phone untuk Admin LSP/Superadmin dan assessors.phone untuk Asesor.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'WhatsApp', 'url' => route('whatsapp.dashboard')],
                ['label' => 'Pengaturan Nomor Pengirim'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('whatsapp._nav')

    <div class="alert alert-light border small">
        <i class="bi bi-info-circle me-1"></i>
        Nomor dinormalisasi ke format E.164 tanpa tanda plus (misalnya <code>0812...</code> menjadi <code>62812...</code>). Nomor Asesor hanya diambil dari kolom <code>assessors.phone</code> pada profil Asesor di database, bukan dari input bebas saat mengirim pesan.
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-telephone me-1"></i> Nomor Pengirim Saya</div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger small">
                            <ul class="mb-0 ps-3">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="small mb-3">
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Nama</span><span class="fw-semibold">{{ $profile['name'] }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Peran</span><span>{{ $profile['role_label'] }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Sumber Nomor</span><span>{{ $profile['source'] }}</span></div>
                        <div class="d-flex justify-content-between py-1"><span class="text-muted">Nomor Ternormalisasi</span><span class="font-monospace">{{ $profile['phone'] ? '+'.$profile['phone'] : 'Belum valid' }}</span></div>
                    </div>

                    @if (! $profile['valid'])
                        <div class="alert alert-warning small">
                            <i class="bi bi-exclamation-triangle me-1"></i> {{ $profile['warning'] }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('whatsapp.sender.update') }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="sender_phone" class="form-label fw-semibold">Nomor WhatsApp Pengirim</label>
                            <input type="text" id="sender_phone" name="phone" value="{{ old('phone', $profile['raw_phone'] ?? $profile['phone'] ?? '') }}" maxlength="30" required class="form-control font-monospace @error('phone') is-invalid @enderror" placeholder="08xxxxxxxxxx atau +628xxxxxxxxxx">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">
                                @if ($profile['role'] === 'asesor')
                                    Perubahan disimpan ke <code>assessors.phone</code> pada profil Asesor Anda.
                                @else
                                    Perubahan disimpan ke <code>users.phone</code> pada akun Anda.
                                @endif
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Nomor Pengirim</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-info-circle me-1"></i> Catatan Penggunaan Nomor</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3">
                        <li>Nomor penerima diambil dari <code>applicants.whatsapp</code>, dengan fallback <code>applicants.phone</code>.</li>
                        <li>Format yang diterima: awalan <code>08...</code>, <code>8...</code>, <code>62...</code>, atau <code>+62...</code>, serta nomor E.164 internasional yang valid.</li>
                        <li>Karakter huruf dan nomor yang terlalu pendek/panjang ditolak saat validasi.</li>
                        <li>Tautan <code>https://wa.me</code> membuka WhatsApp dengan pesan terisi, tetapi tidak memaksa nomor pengirim yang dipakai.</li>
                        <li>Pastikan nomor yang disimpan adalah nomor aktif yang dikelola pengirim.</li>
                    </ul>
                </div>
            </div>

            @if (! empty($adminSenders))
                <div class="card sim-card mt-3">
                    <div class="card-header fw-semibold"><i class="bi bi-people me-1"></i> Daftar Nomor Pengirim Admin LSP / Superadmin</div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Nama</th>
                                    <th>Peran</th>
                                    <th>Nomor</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($adminSenders as $admin)
                                    <tr class="small">
                                        <td>{{ $admin['name'] }}</td>
                                        <td>{{ $admin['role_label'] }}</td>
                                        <td class="font-monospace">{{ $admin['phone'] ? '+'.$admin['phone'] : ($admin['raw_phone'] ?: '-') }}</td>
                                        <td>
                                            @if ($admin['valid'])
                                                <span class="badge text-bg-success">Valid</span>
                                            @else
                                                <span class="badge text-bg-warning">Belum valid</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="card-footer small text-muted">Setiap pengguna mengubah nomornya sendiri melalui halaman ini agar jejak audit tetap jelas.</div>
                </div>
            @endif
        </div>
    </div>
@endsection
