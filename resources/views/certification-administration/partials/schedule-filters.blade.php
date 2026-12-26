@php
    $showStatus = $showStatus ?? false;
    $showAssessor = $showAssessor ?? true;
    $statusOptions = $showStatus ? \App\Enums\ScheduleStatus::options() : [];
@endphp
<div class="col-6 col-md-2">
    <label class="form-label small fw-semibold" for="filter-date-from">Dari Tanggal</label>
    <input id="filter-date-from" type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
</div>
<div class="col-6 col-md-2">
    <label class="form-label small fw-semibold" for="filter-date-to">Sampai Tanggal</label>
    <input id="filter-date-to" type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
</div>
<div class="col-6 col-md-2">
    <label class="form-label small fw-semibold" for="filter-scheme">Skema</label>
    <select id="filter-scheme" name="scheme_id" class="form-select">
        <option value="">Semua</option>
        @foreach (($options['schemes'] ?? collect()) as $scheme)
            <option value="{{ $scheme->id }}" @selected((int) ($filters['scheme_id'] ?? 0) === $scheme->id)>{{ $scheme->name }}</option>
        @endforeach
    </select>
</div>
<div class="col-6 col-md-2">
    <label class="form-label small fw-semibold" for="filter-mitra">Mitra</label>
    <select id="filter-mitra" name="mitra_id" class="form-select">
        <option value="">Semua</option>
        @foreach (($options['mitras'] ?? collect()) as $mitra)
            <option value="{{ $mitra->id }}" @selected((int) ($filters['mitra_id'] ?? 0) === $mitra->id)>{{ $mitra->name }}</option>
        @endforeach
    </select>
</div>
<div class="col-6 col-md-2">
    <label class="form-label small fw-semibold" for="filter-tuk">TUK</label>
    <select id="filter-tuk" name="tuk_id" class="form-select">
        <option value="">Semua</option>
        @foreach (($options['tuks'] ?? collect()) as $tuk)
            <option value="{{ $tuk->id }}" @selected((int) ($filters['tuk_id'] ?? 0) === $tuk->id)>{{ $tuk->name }}</option>
        @endforeach
    </select>
</div>
@if ($showAssessor)
    <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold" for="filter-assessor">Asesor</label>
        <select id="filter-assessor" name="assessor_id" class="form-select">
            <option value="">Semua</option>
            @foreach (($options['assessors'] ?? collect()) as $assessor)
                <option value="{{ $assessor->id }}" @selected((int) ($filters['assessor_id'] ?? 0) === $assessor->id)>{{ $assessor->name }}</option>
            @endforeach
        </select>
    </div>
@endif
@if ($showStatus)
    <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold" for="filter-status">Status Jadwal</label>
        <select id="filter-status" name="status" class="form-select">
            <option value="">Semua</option>
            @foreach ($statusOptions as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
@endif
