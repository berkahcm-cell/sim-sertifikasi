@php
    $waUser = auth()->user();
    $waNav = [
        ['label' => 'Dashboard WhatsApp', 'route' => 'whatsapp.dashboard', 'icon' => 'bi-speedometer2', 'permission' => 'whatsapp.view', 'active' => 'whatsapp.dashboard'],
        ['label' => 'Kirim Notifikasi', 'route' => 'whatsapp.send.index', 'icon' => 'bi-send', 'permission' => 'whatsapp.view', 'active' => 'whatsapp.send.*'],
        ['label' => 'Progress Sertifikasi', 'route' => 'whatsapp.progress.index', 'icon' => 'bi-signpost-split', 'permission' => 'whatsapp.view', 'active' => 'whatsapp.progress.*'],
        ['label' => 'Template Pesan', 'route' => 'whatsapp.templates.index', 'icon' => 'bi-chat-square-text', 'permission' => 'whatsapp.template.view', 'active' => 'whatsapp.templates.*'],
        ['label' => 'Riwayat Notifikasi', 'route' => 'whatsapp.history.index', 'icon' => 'bi-clock-history', 'permission' => 'whatsapp.history.view', 'active' => 'whatsapp.history.*'],
        ['label' => 'Pengaturan Nomor Pengirim', 'route' => 'whatsapp.sender.edit', 'icon' => 'bi-telephone', 'permission' => 'whatsapp.view', 'active' => 'whatsapp.sender.*'],
    ];
@endphp

<ul class="nav nav-pills flex-wrap gap-1 mb-3">
    @foreach ($waNav as $item)
        @if ($waUser?->can($item['permission']) && \Illuminate\Support\Facades\Route::has($item['route']))
            <li class="nav-item">
                <a href="{{ route($item['route']) }}"
                   class="nav-link py-1 px-2 {{ request()->routeIs($item['active']) ? 'active' : 'bg-white border text-body' }}">
                    <i class="bi {{ $item['icon'] }} me-1"></i>{{ $item['label'] }}
                </a>
            </li>
        @endif
    @endforeach
</ul>
