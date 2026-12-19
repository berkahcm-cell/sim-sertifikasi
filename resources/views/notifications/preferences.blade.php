@extends('layouts.app')

@section('title', 'Preferensi Notifikasi')

@section('page-header')
    <x-page-header title="Preferensi Notifikasi" subtitle="Atur kanal dan kategori notifikasi yang ingin Anda terima.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Notifikasi', 'url' => route('notifications.index')],
                ['label' => 'Preferensi'],
            ]" />
        </x-slot:breadcrumb>
    </x-page-header>
@endsection

@section('content')
    @include('payments._flash')

    <div class="card sim-card">
        <div class="card-body">
            <form method="POST" action="{{ route('notifications.preferences.update') }}" class="row g-3">
                @csrf
                @method('PUT')

                <div class="col-12">
                    <div class="form-check form-switch">
                        <input type="hidden" name="database_enabled" value="0">
                        <input class="form-check-input" type="checkbox" name="database_enabled" value="1" id="database_enabled" @checked($preference->database_enabled)>
                        <label class="form-check-label" for="database_enabled">Notifikasi dalam aplikasi (database)</label>
                    </div>
                    <div class="form-check form-switch">
                        <input type="hidden" name="email_enabled" value="0">
                        <input class="form-check-input" type="checkbox" name="email_enabled" value="1" id="email_enabled" @checked($preference->email_enabled) @disabled(! $emailChannelAvailable)>
                        <label class="form-check-label" for="email_enabled">Notifikasi email</label>
                        @if (! $emailChannelAvailable)
                            <div class="form-text">Kanal email sedang dinonaktifkan oleh konfigurasi sistem.</div>
                        @endif
                    </div>
                </div>

                <div class="col-12"><hr class="my-1"><div class="fw-semibold">Kategori</div></div>

                <div class="col-md-4">
                    <div class="form-check form-switch">
                        <input type="hidden" name="payment_notifications" value="0">
                        <input class="form-check-input" type="checkbox" name="payment_notifications" value="1" id="payment_notifications" @checked($preference->payment_notifications)>
                        <label class="form-check-label" for="payment_notifications">Pembayaran &amp; invoice</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-check form-switch">
                        <input type="hidden" name="certificate_notifications" value="0">
                        <input class="form-check-input" type="checkbox" name="certificate_notifications" value="1" id="certificate_notifications" @checked($preference->certificate_notifications)>
                        <label class="form-check-label" for="certificate_notifications">Sertifikat &amp; keputusan</label>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-check form-switch">
                        <input type="hidden" name="assessment_notifications" value="0">
                        <input class="form-check-input" type="checkbox" name="assessment_notifications" value="1" id="assessment_notifications" @checked($preference->assessment_notifications)>
                        <label class="form-check-label" for="assessment_notifications">Jadwal, penugasan &amp; hasil asesmen</label>
                    </div>
                </div>

                <div class="col-12">
                    <button class="btn btn-primary"><i class="bi bi-save me-1"></i> Simpan Preferensi</button>
                </div>
            </form>
        </div>
    </div>
@endsection
