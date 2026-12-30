@extends('layouts.app')

@section('title', 'Paket Laporan Fisik - '.$package->title)

@section('page-header')
    <x-page-header :title="'Paket Laporan Fisik - '.$package->title" :subtitle="(\App\Modules\PhysicalCertificationAdministration\Support\PackageType::tryFrom($package->package_type)?->label() ?? $package->package_type).' · '.($package->schedule?->schedule_number ?? '-').' · '.($package->tuk?->name ?? '-')">
        <x-slot:breadcrumb>
            <x-breadcrumb :items="[
                ['label' => 'Beranda', 'url' => route('home')],
                ['label' => 'Dashboard Administrasi', 'url' => route('admin.physical-admin.dashboard')],
                ['label' => 'Paket Laporan Fisik', 'url' => route('admin.physical-admin.packages.index')],
                ['label' => 'Detail Paket'],
            ]" />
        </x-slot:breadcrumb>
        <x-slot:actions>
            <a href="{{ route('admin.physical-admin.packages.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Kembali</a>
        </x-slot:actions>
    </x-page-header>
@endsection

@section('content')
    @if (session('status'))
        <div class="alert alert-success small">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger small"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <div class="alert alert-secondary small">
        Status paket: <span class="badge text-bg-{{ $package->isFinal() ? 'success' : 'secondary' }}">{{ ucfirst($package->status) }}</span> &middot;
        Nomor: <strong>{{ $package->package_number ?: 'Belum bernomor' }}</strong> &middot;
        Kegiatan: <strong>{{ $package->schedule?->schedule_number ?? '-' }}</strong> &middot;
        TUK: <strong>{{ $package->tuk?->name ?? '-' }}</strong>
        @if ($package->file_path)
            &middot; Berkas PDF privat tersimpan ({{ number_format((int) $package->file_size, 0, ',', '.') }} byte, checksum {{ substr((string) $package->checksum, 0, 12) }})
        @endif
    </div>

    @if (! empty($package->warnings))
        <div class="alert alert-warning small">
            <strong><i class="bi bi-exclamation-triangle me-1"></i> Peringatan kelengkapan:</strong>
            <ul class="mb-0 mt-1">
                @foreach ($package->warnings as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </div>
    @else
        <div class="alert alert-success small"><i class="bi bi-check2-circle me-1"></i> Semua dokumen wajib untuk jenis paket ini telah tersedia dan berstatus final.</div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-xl-8">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-list-ol me-1"></i> Daftar Dokumen dalam Paket</div>
                <div class="card-body">
                    @if ($canManage)
                        <form method="POST" action="{{ route('admin.physical-admin.packages.update', $package->id) }}">
                            @csrf
                            @method('PUT')
                            <div class="table-responsive">
                                <table class="table table-sm align-middle">
                                    <thead class="table-light"><tr><th>Urutan</th><th>Dokumen</th><th>Status</th><th>Nomor / Versi</th><th>Disertakan</th><th>Peringatan</th></tr></thead>
                                    <tbody>
                                        @forelse ($package->items as $item)
                                            <tr>
                                                <td style="width:80px"><input type="number" min="1" max="999" name="items[{{ $item->id }}][sort_order]" value="{{ $item->sort_order }}" class="form-control form-control-sm"></td>
                                                <td>
                                                    <input type="text" name="items[{{ $item->id }}][title]" value="{{ $item->title }}" class="form-control form-control-sm mb-1" maxlength="200">
                                                    <div class="small text-muted">{{ \App\Modules\PhysicalCertificationAdministration\Support\DocumentType::tryFrom($item->document_type)?->shortLabel() ?? $item->document_type }}</div>
                                                </td>
                                                <td class="small">{{ \App\Modules\PhysicalCertificationAdministration\Support\DocumentStatus::tryFrom((string) $item->document_status)?->label() ?? ($item->document_status ?: '-') }}</td>
                                                <td class="small">{{ $item->document_number ?: '-' }} / v{{ $item->version }}</td>
                                                <td>
                                                    <input type="hidden" name="items[{{ $item->id }}][include]" value="0">
                                                    <input type="checkbox" class="form-check-input" name="items[{{ $item->id }}][include]" value="1" @checked($item->include)>
                                                </td>
                                                <td class="small text-danger">{{ $item->warning ?: '-' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="6" class="text-center text-muted">Belum ada item. Klik "Susun Ulang" untuk mengambil dokumen dari registri.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-save me-1"></i> Simpan Pilihan &amp; Urutan</button>
                        </form>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead class="table-light"><tr><th>Urutan</th><th>Dokumen</th><th>Status</th><th>Nomor / Versi</th><th>Disertakan</th><th>Peringatan</th></tr></thead>
                                <tbody>
                                    @forelse ($package->items as $item)
                                        <tr>
                                            <td>{{ $item->sort_order }}</td>
                                            <td>{{ $item->title }}</td>
                                            <td>{{ \App\Modules\PhysicalCertificationAdministration\Support\DocumentStatus::tryFrom((string) $item->document_status)?->label() ?? ($item->document_status ?: '-') }}</td>
                                            <td>{{ $item->document_number ?: '-' }} / v{{ $item->version }}</td>
                                            <td>{{ $item->include ? 'Ya' : 'Tidak' }}</td>
                                            <td class="small text-danger">{{ $item->warning ?: '-' }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center text-muted">Belum ada item.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                    @if ($canManage && ! $package->isFinal())
                        <div class="small text-muted mt-2">Dokumen belum final yang dicentang otomatis dikecualikan oleh sistem dan diberi peringatan. Paket final tidak dapat diubah.</div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <div class="card sim-card">
                <div class="card-header fw-semibold"><i class="bi bi-gear me-1"></i> Tindakan Paket</div>
                <div class="card-body d-grid gap-2">
                    <a href="{{ route('admin.physical-admin.packages.preview', $package->id) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye me-1"></i> Pratinjau Paket</a>
                    <a href="{{ route('admin.physical-admin.packages.preview', ['package' => $package->id, 'pdf' => 1]) }}" class="btn btn-outline-danger btn-sm"><i class="bi bi-file-earmark-pdf me-1"></i> Unduh PDF Gabungan</a>
                    @if ($package->file_path)
                        <a href="{{ route('admin.physical-admin.packages.download', $package->id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-download me-1"></i> Unduh Berkas Arsip PDF</a>
                    @endif

                    @if ($canManage && ! $package->isFinal())
                        <form method="POST" action="{{ route('admin.physical-admin.packages.refresh', $package->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-secondary btn-sm w-100"><i class="bi bi-arrow-repeat me-1"></i> Susun Ulang dari Registri</button>
                        </form>
                    @endif

                    @if ($canFinalize && ! $package->isFinal())
                        <form method="POST" action="{{ route('admin.physical-admin.packages.finalize', $package->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-success btn-sm w-100" onclick="return confirm('Finalisasi paket? Paket final tidak dapat diubah dan PDF gabungan akan diarsipkan secara privat.')"><i class="bi bi-shield-check me-1"></i> Finalisasi Paket</button>
                        </form>
                        <div class="small text-muted">Finalisasi mensyaratkan seluruh dokumen wajib sudah final dan disertakan, serta menerbitkan nomor paket.</div>
                    @elseif (! $package->isFinal())
                        <div class="small text-muted">Finalisasi paket dilakukan oleh peran LSP yang berwenang (superadmin/Admin LSP).</div>
                    @endif

                    @if ($canFinalize && $package->status === 'final')
                        <form method="POST" action="{{ route('admin.physical-admin.packages.archive', $package->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-outline-dark btn-sm w-100"><i class="bi bi-archive me-1"></i> Arsipkan Paket</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
