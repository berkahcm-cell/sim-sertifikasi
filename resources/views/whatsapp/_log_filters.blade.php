@php
    $f = $filters ?? [];
@endphp

<div class="card sim-card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route($filterRoute) }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label for="filter_search" class="form-label small fw-semibold mb-1">Pencarian</label>
                <input type="text" id="filter_search" name="search" value="{{ $f['search'] ?? '' }}" maxlength="150" class="form-control form-control-sm" placeholder="Nama, nomor, nomor pendaftaran, pesan">
            </div>
            <div class="col-md-2 col-lg-1">
                <label for="filter_date_from" class="form-label small fw-semibold mb-1">Dari Tanggal</label>
                <input type="date" id="filter_date_from" name="date_from" value="{{ $f['date_from'] ?? '' }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 col-lg-1">
                <label for="filter_date_to" class="form-label small fw-semibold mb-1">Sampai Tanggal</label>
                <input type="date" id="filter_date_to" name="date_to" value="{{ $f['date_to'] ?? '' }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 col-lg-2">
                <label for="filter_status" class="form-label small fw-semibold mb-1">Status</label>
                <select id="filter_status" name="status" class="form-select form-select-sm">
                    <option value="">Semua Status</option>
                    @foreach (($statusOptions ?? []) as $value => $label)
                        <option value="{{ $value }}" @selected(($f['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-lg-2">
                <label for="filter_sender" class="form-label small fw-semibold mb-1">Pengirim</label>
                <select id="filter_sender" name="sender_user_id" class="form-select form-select-sm">
                    <option value="">Semua Pengirim</option>
                    @foreach (($senderOptions ?? []) as $value => $label)
                        <option value="{{ $value }}" @selected((string) ($f['sender_user_id'] ?? '') === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-lg-2">
                <label for="filter_applicant" class="form-label small fw-semibold mb-1">Asesi</label>
                <select id="filter_applicant" name="applicant_id" class="form-select form-select-sm">
                    <option value="">Semua Asesi</option>
                    @foreach (($applicantOptions ?? []) as $value => $label)
                        <option value="{{ $value }}" @selected((string) ($f['applicant_id'] ?? '') === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-lg-2">
                <label for="filter_scheme" class="form-label small fw-semibold mb-1">Skema</label>
                <select id="filter_scheme" name="scheme_id" class="form-select form-select-sm">
                    <option value="">Semua Skema</option>
                    @foreach (($schemeOptions ?? []) as $value => $label)
                        <option value="{{ $value }}" @selected((string) ($f['scheme_id'] ?? '') === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-lg-2">
                <label for="filter_tuk" class="form-label small fw-semibold mb-1">TUK</label>
                <select id="filter_tuk" name="tuk_id" class="form-select form-select-sm">
                    <option value="">Semua TUK</option>
                    @foreach (($tukOptions ?? []) as $value => $label)
                        <option value="{{ $value }}" @selected((string) ($f['tuk_id'] ?? '') === (string) $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i> Terapkan</button>
                <a href="{{ route($filterRoute) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>
