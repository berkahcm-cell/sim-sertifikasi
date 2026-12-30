@php
    $showStatus = $showStatus ?? false;
    $showYear = $showYear ?? true;
    $scheduleStatuses = $scheduleStatuses ?? \App\Enums\ScheduleStatus::options();
@endphp
@if ($showYear)
    <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold" for="filter-year">Tahun</label>
        <input id="filter-year" type="number" min="2000" max="2100" name="year" class="form-control" value="{{ $filters['year'] ?? '' }}">
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold" for="filter-month">Bulan</label>
        <select id="filter-month" name="month" class="form-select">
            <option value="">Semua</option>
            @foreach ([1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'] as $num => $label)
                <option value="{{ $num }}" @selected((int) ($filters['month'] ?? 0) === $num)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
@endif
<div class="col-6 col-md-2">
    <label class="form-label small fw-semibold" for="filter-period-from">Periode Dari</label>
    <input id="filter-period-from" type="date" name="period_from" class="form-control" value="{{ $filters['period_from'] ?? '' }}">
</div>
<div class="col-6 col-md-2">
    <label class="form-label small fw-semibold" for="filter-period-to">Periode Sampai</label>
    <input id="filter-period-to" type="date" name="period_to" class="form-control" value="{{ $filters['period_to'] ?? '' }}">
</div>
<div class="col-6 col-md-2">
    <label class="form-label small fw-semibold" for="filter-scheme">Skema</label>
    <select id="filter-scheme" name="scheme_id" class="form-select">
        <option value="">Semua</option>
        @foreach (($options['schemes'] ?? []) as $id => $name)
            <option value="{{ $id }}" @selected((int) ($filters['scheme_id'] ?? 0) === (int) $id)>{{ $name }}</option>
        @endforeach
    </select>
</div>
<div class="col-6 col-md-2">
    <label class="form-label small fw-semibold" for="filter-mitra">Mitra</label>
    <select id="filter-mitra" name="mitra_id" class="form-select">
        <option value="">Semua</option>
        @foreach (($options['mitras'] ?? []) as $id => $name)
            <option value="{{ $id }}" @selected((int) ($filters['mitra_id'] ?? 0) === (int) $id)>{{ $name }}</option>
        @endforeach
    </select>
</div>
<div class="col-6 col-md-2">
    <label class="form-label small fw-semibold" for="filter-tuk">TUK</label>
    <select id="filter-tuk" name="tuk_id" class="form-select">
        <option value="">Semua</option>
        @foreach (($options['tuks'] ?? []) as $id => $name)
            <option value="{{ $id }}" @selected((int) ($filters['tuk_id'] ?? 0) === (int) $id)>{{ $name }}</option>
        @endforeach
    </select>
</div>
@if ($showStatus)
    <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold" for="filter-schedule-status">Status Kegiatan</label>
        <select id="filter-schedule-status" name="schedule_status" class="form-select">
            <option value="">Semua</option>
            @foreach ($scheduleStatuses as $value => $label)
                <option value="{{ $value }}" @selected(($filters['schedule_status'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
@endif
<div class="col-6 col-md-2">
    <label class="form-label small fw-semibold" for="filter-q">Cari</label>
    <input id="filter-q" type="text" name="q" maxlength="100" class="form-control" value="{{ $filters['q'] ?? '' }}" placeholder="Nomor / judul">
</div>
