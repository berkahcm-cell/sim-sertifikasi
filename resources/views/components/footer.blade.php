@php
    $footerIdentity = app(\App\Modules\ApplicationSettings\Services\ApplicationSettingsService::class)->identity();
@endphp
<footer class="app-footer sim-footer">
    <div class="container-fluid d-flex flex-column flex-md-row justify-content-between gap-2 py-1">
        <span>&copy; {{ now()->year }} {{ $footerIdentity['app_name'] }} &middot; {{ $footerIdentity['lsp_name'] }}. {{ $footerIdentity['app_footer_text'] }}</span>
        <span class="d-flex flex-wrap align-items-center gap-3">
            <span><i class="bi bi-database-check me-1"></i>PostgreSQL</span>
            <a href="{{ route('health') }}" class="link-secondary text-decoration-none" target="_blank" rel="noopener">Status sistem</a>
            <span>v{{ config('sim_serti.version') }}</span>
        </span>
    </div>
</footer>
