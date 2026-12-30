@php
    $tabs = [
        ['label' => 'Ringkasan', 'route' => 'admin.application-settings.dashboard', 'icon' => 'bi-grid-1x2', 'active' => 'admin.application-settings.dashboard'],
        ['label' => 'Identitas', 'route' => 'admin.application-settings.identity.edit', 'icon' => 'bi-building', 'active' => 'admin.application-settings.identity.*'],
        ['label' => 'Penomoran', 'route' => 'admin.application-settings.numbering.edit', 'icon' => 'bi-123', 'active' => 'admin.application-settings.numbering.*'],
        ['label' => 'Template Asesmen', 'route' => 'admin.application-settings.assessment.edit', 'icon' => 'bi-layout-text-window-reverse', 'active' => 'admin.application-settings.assessment.*'],
        ['label' => 'Sertifikat', 'route' => 'admin.application-settings.certificate.edit', 'icon' => 'bi-award', 'active' => 'admin.application-settings.certificate.*'],
        ['label' => 'Notifikasi & Email', 'route' => 'admin.application-settings.notification.edit', 'icon' => 'bi-envelope', 'active' => 'admin.application-settings.notification.*'],
        ['label' => 'Pembayaran', 'route' => 'admin.application-settings.payment.edit', 'icon' => 'bi-credit-card', 'active' => 'admin.application-settings.payment.*'],
    ];
@endphp

<div class="card sim-card mb-3">
    <div class="card-body py-2">
        <ul class="nav nav-pills flex-wrap gap-1">
            @foreach ($tabs as $tab)
                <li class="nav-item">
                    <a href="{{ route($tab['route']) }}"
                       class="nav-link {{ request()->routeIs($tab['active']) ? 'active' : 'text-body' }}">
                        <i class="bi {{ $tab['icon'] }} me-1"></i>{{ $tab['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</div>
