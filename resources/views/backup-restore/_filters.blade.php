<form method="GET" action="{{ $action }}" class="row g-2 align-items-end">
    <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold" for="filter-date-from">Tanggal Dari</label>
        <input type="date" id="filter-date-from" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control form-control-sm">
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold" for="filter-date-to">Tanggal Sampai</label>
        <input type="date" id="filter-date-to" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control form-control-sm">
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold" for="filter-type">Jenis Backup</label>
        <select id="filter-type" name="backup_type" class="form-select form-select-sm">
            <option value="">Semua jenis</option>
            @foreach (($typeOptions ?? []) as $value => $label)
                <option value="{{ $value }}" @selected(($filters['backup_type'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold" for="filter-status">Status</label>
        <select id="filter-status" name="status" class="form-select form-select-sm">
            <option value="">Semua status</option>
            @foreach (($statusOptions ?? []) as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold" for="filter-user">Pengguna</label>
        <select id="filter-user" name="user_id" class="form-select form-select-sm">
            <option value="">Semua pengguna</option>
            @foreach (($userOptions ?? []) as $id => $name)
                <option value="{{ $id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $id)>{{ $name }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label small fw-semibold" for="filter-storage">Lokasi Penyimpanan</label>
        <select id="filter-storage" name="storage_disk" class="form-select form-select-sm">
            <option value="">Semua lokasi</option>
            @foreach (($diskOptions ?? []) as $value => $label)
                <option value="{{ $value }}" @selected(($filters['storage_disk'] ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-12 d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel me-1"></i> Terapkan Filter</button>
        <a href="{{ $action }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise me-1"></i> Reset</a>
    </div>
</form>
