@extends('layouts.app')

@section('title', 'Detail Progress Sertifikasi')

@section('page-header')
    <x-page-header :title="'Progress Sertifikasi — '.$registration->displayNumber()" subtitle="Rincian indikator progress dan data placeholder yang digunakan untuk menyiapkan pesan WhatsApp.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Progress Sertifikasi', 'url' => route('whatsapp.progress.index')],
                ['label' => $registration->displayNumber()],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('whatsapp.progress.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
            @if ($canSend)
                <a href="{{ route('whatsapp.send.preview', $registration) }}" class="btn btn-primary btn-sm"><i class="bi bi-whatsapp me-1"></i> Siapkan Notifikasi</a>
            @endif
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @include('whatsapp._nav')

    <div class="row g-3">
        <div class="col-lg-7">
            @include('whatsapp._progress_card', [
                'progress' => $progress,
                'registration' => $registration,
                'progressShowUrl' => null,
            ])
        </div>
        <div class="col-lg-5">
            <div class="card sim-card h-100">
                <div class="card-header fw-semibold"><i class="bi bi-braces me-1"></i> Data Placeholder Aktual</div>
                <div class="card-body">
                    <p class="small text-muted">Nilai berikut diambil dari data aktual pendaftaran dan modul terkait untuk mengisi pesan WhatsApp.</p>
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 small">
                            <tbody>
                                @foreach (\App\Modules\WhatsAppNotification\Services\TemplatePlaceholderService::ALLOWED as $key => $label)
                                    <tr>
                                        <th class="text-muted fw-normal" style="width: 45%;">{{ $label }}<div class="font-monospace small">{{ '{'.$key.'}' }}</div></th>
                                        <td class="text-break">{{ $progress['context'][$key] ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (auth()->user()?->can('registrations.view'))
        <div class="mt-3">
            <a href="{{ route('registrations.show', $registration) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-clipboard-plus me-1"></i> Buka Detail Pendaftaran</a>
        </div>
    @endif
@endsection
