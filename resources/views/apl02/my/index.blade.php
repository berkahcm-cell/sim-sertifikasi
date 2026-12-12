@extends('layouts.app')

@section('title', 'Formulir APL-02 Saya')

@section('page-header')
    <x-page-header title="Formulir APL-02" subtitle="Daftar asesmen mandiri, progres pengisian, dan status pengajuan Anda.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Pendaftaran Saya', 'url' => route('registrations.my.index')],
                ['label' => 'APL-02'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('registrations.my.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Pendaftaran Saya
            </a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @php($service = app(\App\Modules\Registration\Services\Apl02Service::class))

    <div class="alert alert-light border small">
        <i class="bi bi-info-circle me-1"></i>
        APL-02 adalah <strong>asesmen mandiri</strong>. Pilihan K/BK di sini bukan keputusan kompetensi final;
        hasil akhir tetap ditetapkan melalui proses asesmen oleh Asesor yang berwenang.
    </div>

    <div class="card sim-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span>Daftar Formulir APL-02</span>
            <span class="badge text-bg-light fw-normal">{{ $forms->total() }} formulir</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Nomor Formulir</th>
                        <th scope="col">Skema</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="text-center">Progres</th>
                        <th scope="col">Diperbarui</th>
                        <th scope="col" class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($forms as $form)
                        @php($progress = $service->progress($form))
                        <tr>
                            <td class="small">
                                <div class="font-monospace fw-semibold">{{ $form->displayNumber() }}</div>
                                <div class="text-muted">{{ $form->registration?->registration_number }}</div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $form->registration?->scheme?->name ?? '-' }}</div>
                                <div class="text-muted font-monospace">{{ $form->registration?->scheme?->code }}</div>
                            </td>
                            <td><x-apl02-status :status="$form->status" /></td>
                            <td class="text-center small" style="min-width: 120px;">
                                <div class="progress" style="height: .5rem;">
                                    <div class="progress-bar bg-success" style="width: {{ $progress['percentage'] }}%"></div>
                                </div>
                                <div class="text-muted mt-1">{{ $progress['answered'] }}/{{ $progress['criteria'] }} KUK &middot; {{ $progress['percentage'] }}%</div>
                            </td>
                            <td class="small text-muted">{{ $form->updated_at?->format('d-m-Y H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('apl02.my.show', ['registration' => $form->registration_id]) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-box-arrow-in-right me-1"></i> Buka
                                </a>
                                @if ($form->isEditableByApplicant())
                                    <a href="{{ route('apl02.my.edit', ['registration' => $form->registration_id]) }}" class="btn btn-sm btn-primary">
                                        <i class="bi bi-pencil-square me-1"></i> Lanjutkan
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4 small">
                                Belum ada formulir APL-02. Buka pendaftaran yang APL-01-nya sudah terverifikasi untuk mulai mengisi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($forms->hasPages())
            <div class="card-footer bg-white">{{ $forms->links() }}</div>
        @endif
    </div>
@endsection
