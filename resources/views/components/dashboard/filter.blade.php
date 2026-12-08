@props([
    'range',
    'action' => null,
])

@php
    $action = $action ?? url()->current();
    $filters = [
        'today' => 'Hari ini',
        '7_days' => '7 hari terakhir',
        '30_days' => '30 hari terakhir',
        'this_month' => 'Bulan ini',
        'this_year' => 'Tahun ini',
        'custom' => 'Rentang khusus',
    ];
@endphp

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-dashboard-filter]').forEach(function (form) {
                    var select = form.querySelector('[data-filter-select]');
                    var custom = form.querySelector('[data-custom-range]');
                    if (! select || ! custom) {
                        return;
                    }
                    var toggle = function () {
                        custom.classList.toggle('d-none', select.value !== 'custom');
                    };
                    select.addEventListener('change', toggle);
                    toggle();
                });
            });
        </script>
    @endpush
@endonce

<form method="GET" action="{{ $action }}" class="card sim-card mb-3" data-dashboard-filter>
    <div class="card-body py-3">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4 col-xl-3">
                <label class="form-label small fw-semibold mb-1" for="dashboard-filter">Periode</label>
                <select name="filter" id="dashboard-filter" class="form-select form-select-sm" data-filter-select>
                    @foreach ($filters as $value => $label)
                        <option value="{{ $value }}" @selected($range->key === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-8 col-xl-5" data-custom-range>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1" for="dashboard-start-date">Tanggal awal</label>
                        <input
                            type="date"
                            class="form-control form-control-sm"
                            id="dashboard-start-date"
                            name="start_date"
                            value="{{ $range->fromDate() }}"
                            max="{{ now()->toDateString() }}"
                        >
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1" for="dashboard-end-date">Tanggal akhir</label>
                        <input
                            type="date"
                            class="form-control form-control-sm"
                            id="dashboard-end-date"
                            name="end_date"
                            value="{{ $range->toDate() }}"
                            max="{{ now()->toDateString() }}"
                        >
                    </div>
                </div>
            </div>
            <div class="col-12 col-xl-4">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-funnel me-1"></i> Terapkan
                    </button>
                    <a href="{{ $action }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    <span class="small text-muted ms-auto">
                        <i class="bi bi-calendar-range me-1"></i>{{ $range->label }}:
                        {{ $range->from->format('d-m-Y') }} s.d. {{ $range->to->format('d-m-Y') }}
                    </span>
                </div>
            </div>
        </div>
        @if ($errors->any())
            <div class="alert alert-danger small mb-0 mt-2 py-2">
                {{ $errors->first() }}
            </div>
        @endif
    </div>
</form>
