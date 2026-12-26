@extends('layouts.app')

@section('title', 'Buat Berita Acara Asesmen')

@section('page-header')
    <x-page-header title="Buat Draf Berita Acara Asesmen" subtitle="Pilih jadwal nyata. Draf mengambil snapshot peserta, kehadiran, dan asesor pada saat dibuat.">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.assessment-admin.dashboard')],
                ['label' => 'Berita Acara Asesmen', 'url' => route('admin.assessment-admin.minutes.index')],
                ['label' => 'Buat Draf'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.assessment-admin.minutes.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    <div class="alert alert-info small" role="alert">
        <i class="bi bi-info-circle me-1"></i>
        Berita acara yang dibuat berstatus <strong>Draf</strong> dan belum bernomor. Finalisasi hanya dapat dilakukan setelah review. Revisi setelah final dilakukan dengan alasan dan tercatat sebagai versi baru.
    </div>

    <form method="POST" action="{{ route('admin.assessment-admin.minutes.store') }}" class="card sim-card">
        @csrf
        <div class="card-header fw-semibold">Data Draf Berita Acara</div>
        <div class="card-body row g-3">
            <div class="col-12">
                <label class="form-label fw-semibold" for="minute-schedule">Jadwal Asesmen</label>
                <select id="minute-schedule" name="schedule_id" class="form-select @error('schedule_id') is-invalid @enderror" required>
                    <option value="">Pilih jadwal...</option>
                    @foreach ($schedules as $schedule)
                        <option value="{{ $schedule->id }}" @selected((int) old('schedule_id', $selectedScheduleId) === $schedule->id)>
                            {{ $schedule->schedule_number ?: '#'.$schedule->id }} &middot; {{ $schedule->assessment_date?->format('d-m-Y') ?? '-' }} &middot; {{ $schedule->title ?: $schedule->displayTitle() }} &middot; {{ $schedule->scheme?->name ?? '-' }} &middot; {{ $schedule->tuk?->name ?? '-' }}
                        </option>
                    @endforeach
                </select>
                @error('schedule_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                @if ($schedules->isEmpty())
                    <div class="form-text text-danger">Belum ada jadwal dalam lingkup Anda.</div>
                @endif
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold" for="minute-summary">Ringkasan Pelaksanaan</label>
                <textarea id="minute-summary" name="summary" class="form-control @error('summary') is-invalid @enderror" rows="3" maxlength="4000">{{ old('summary') }}</textarea>
                @error('summary')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label fw-semibold" for="minute-obstacles">Hambatan Pelaksanaan</label>
                <textarea id="minute-obstacles" name="obstacles" class="form-control @error('obstacles') is-invalid @enderror" rows="3" maxlength="4000">{{ old('obstacles') }}</textarea>
                @error('obstacles')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label fw-semibold" for="minute-notes">Catatan Khusus</label>
                <textarea id="minute-notes" name="special_notes" class="form-control @error('special_notes') is-invalid @enderror" rows="3" maxlength="4000">{{ old('special_notes') }}</textarea>
                @error('special_notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="card-footer bg-white d-flex flex-wrap justify-content-end gap-2">
            <a href="{{ route('admin.assessment-admin.minutes.index') }}" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-primary" @disabled($schedules->isEmpty())><i class="bi bi-save me-1"></i> Simpan Draf</button>
        </div>
    </form>
@endsection
