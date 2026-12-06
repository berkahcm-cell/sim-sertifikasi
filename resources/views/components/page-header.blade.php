@props([
    'title',
    'subtitle' => null,
])

<div class="app-content-header">
    <div class="container-fluid py-2">
        <div class="row align-items-center g-2">
            <div class="col-lg-8">
                <h1 class="sim-page-title mb-0">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="text-muted small mb-0 mt-1">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($breadcrumb)
                <div class="col-lg-4">
                    <div class="sim-breadcrumb d-flex justify-content-lg-end">
                        {{ $breadcrumb }}
                    </div>
                </div>
            @endisset
        </div>
        @isset($actions)
            <div class="d-flex flex-wrap justify-content-lg-end gap-2 mt-2">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
