@props([
    'action',
    'term' => '',
    'placeholder' => 'Cari modul, misalnya invoice, sertifikat, atau jadwal...',
])

<form method="GET" action="{{ $action }}" class="sim-module-search" role="search" {{ $attributes }}>
    <label for="module-search-input" class="visually-hidden">Cari modul</label>
    <div class="input-group">
        <span class="input-group-text bg-white border-end-0 text-muted" aria-hidden="true">
            <i class="bi bi-search"></i>
        </span>
        <input
            type="search"
            id="module-search-input"
            name="q"
            value="{{ $term }}"
            class="form-control border-start-0"
            placeholder="{{ $placeholder }}"
            maxlength="100"
            autocomplete="off"
        >
        <button type="submit" class="btn btn-primary px-3">
            Cari
        </button>
    </div>
</form>
