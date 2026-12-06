@php
    $flashMessages = [
        'success' => ['icon' => 'bi-check-circle-fill', 'class' => 'success'],
        'error' => ['icon' => 'bi-exclamation-octagon-fill', 'class' => 'danger'],
        'warning' => ['icon' => 'bi-exclamation-triangle-fill', 'class' => 'warning'],
        'info' => ['icon' => 'bi-info-circle-fill', 'class' => 'info'],
        'status' => ['icon' => 'bi-info-circle-fill', 'class' => 'info'],
    ];
@endphp

@foreach ($flashMessages as $key => $meta)
    @if (session()->has($key))
        <div class="alert alert-{{ $meta['class'] }} alert-dismissible fade show shadow-sm" role="alert">
            <i class="bi {{ $meta['icon'] }} me-2" aria-hidden="true"></i>
            {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
@endforeach

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <div class="fw-semibold mb-1">
            <i class="bi bi-exclamation-octagon-fill me-2" aria-hidden="true"></i>
            Terdapat {{ $errors->count() }} kesalahan pada data yang dikirim.
        </div>
        <ul class="mb-0 ps-4 small">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif
