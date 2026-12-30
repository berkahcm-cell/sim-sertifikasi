@php
    $currentUser = auth()->user();
    $navbarIdentity = app(\App\Modules\ApplicationSettings\Services\ApplicationSettingsService::class)->identity();
@endphp

<nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
        <ul class="navbar-nav align-items-center">
            <li class="nav-item">
                <a class="nav-link px-2" data-lte-toggle="sidebar" href="#" role="button" aria-label="Buka atau tutup navigasi">
                    <i class="bi bi-list fs-4"></i>
                </a>
            </li>
            <li class="nav-item d-none d-md-block">
                <span class="navbar-text fw-semibold text-body-secondary" title="{{ $navbarIdentity['lsp_name'] }}">
                    {{ $navbarIdentity['lsp_name'] }} &middot; {{ $navbarIdentity['app_footer_text'] }}
                </span>
            </li>
        </ul>

        <ul class="navbar-nav ms-auto align-items-center gap-1">
            <li class="nav-item d-none d-lg-block">
                <a href="{{ route('health') }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-success rounded-pill px-3">
                    <span class="d-inline-block rounded-circle bg-success me-1" style="width: .45rem; height: .45rem;" aria-hidden="true"></span>
                    Status Sistem
                </a>
            </li>
            @if ($currentUser && $currentUser->can('notifications.view') && \Illuminate\Support\Facades\Route::has('notifications.index'))
                @php
                    $navbarUnread = \App\Modules\Notification\Models\Notification::query()
                        ->where('user_id', $currentUser->getKey())
                        ->whereNull('read_at')
                        ->count();
                    $navbarNotifications = \App\Modules\Notification\Models\Notification::query()
                        ->where('user_id', $currentUser->getKey())
                        ->orderByDesc('id')
                        ->limit(5)
                        ->get();
                @endphp
                <li class="nav-item dropdown">
                    <a class="nav-link position-relative px-2" href="#" id="navbar-notifications" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifikasi">
                        <i class="bi bi-bell"></i>
                        @if ($navbarUnread > 0)
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-danger" style="font-size: .6rem;">{{ $navbarUnread > 99 ? '99+' : $navbarUnread }}</span>
                        @endif
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="navbar-notifications" style="min-width: 320px;">
                        <li class="d-flex justify-content-between align-items-center px-3 py-1">
                            <span class="fw-semibold small">Notifikasi</span>
                            <a href="{{ route('notifications.index') }}" class="small text-decoration-none">Lihat semua</a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        @forelse ($navbarNotifications as $navNotification)
                            <li>
                                <a class="dropdown-item small text-wrap {{ $navNotification->isUnread() ? 'fw-semibold' : '' }}" href="{{ route('notifications.index') }}">
                                    <div>{{ $navNotification->title }}</div>
                                    <div class="text-muted fw-normal" style="font-size: .72rem;">{{ $navNotification->created_at?->diffForHumans() }}</div>
                                </a>
                            </li>
                        @empty
                            <li><span class="dropdown-item-text small text-muted">Belum ada notifikasi.</span></li>
                        @endforelse
                    </ul>
                </li>
            @endif
            <li class="nav-item">
                <a class="nav-link px-2" href="{{ route('home') }}" data-bs-toggle="tooltip" title="Beranda publik" aria-label="Beranda publik">
                    <i class="bi bi-house-door"></i>
                </a>
            </li>
            @if ($currentUser)
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 px-2" href="#" id="navbar-user" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <x-user-avatar :user="$currentUser" size="2rem" />
                        <span class="d-none d-sm-inline small fw-semibold">{{ $currentUser->name }}</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="navbar-user">
                        <li>
                            <h6 class="dropdown-header text-truncate">{{ $currentUser->name }}</h6>
                            <span class="dropdown-item-text small text-muted d-block">{{ $currentUser->roleLabel() }}</span>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="{{ route('profile.show') }}"><i class="bi bi-person-circle me-2"></i>Profil Saya</a></li>
                        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="bi bi-gear me-2"></i>Pengaturan Akun</a></li>
                        @if ($currentUser->canManageUsers())
                            <li><a class="dropdown-item" href="{{ route('users.index') }}"><i class="bi bi-people me-2"></i>Manajemen Pengguna</a></li>
                        @endif
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            @endif
        </ul>
    </div>
</nav>
