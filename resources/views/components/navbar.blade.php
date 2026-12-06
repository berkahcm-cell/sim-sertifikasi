<nav class="app-header navbar navbar-expand bg-body">
    <div class="container-fluid">
        <ul class="navbar-nav align-items-center">
            <li class="nav-item">
                <a class="nav-link px-2" data-lte-toggle="sidebar" href="#" role="button" aria-label="Buka atau tutup navigasi">
                    <i class="bi bi-list fs-4"></i>
                </a>
            </li>
            <li class="nav-item d-none d-md-block">
                <span class="navbar-text fw-semibold text-body-secondary">
                    Sistem Informasi Manajemen Sertifikasi Kompetensi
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
            <li class="nav-item">
                <a class="nav-link px-2" href="{{ route('home') }}" data-bs-toggle="tooltip" title="Beranda publik" aria-label="Beranda publik">
                    <i class="bi bi-house-door"></i>
                </a>
            </li>
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle d-flex align-items-center gap-2 px-2" href="#" id="navbar-user" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary" style="width: 2rem; height: 2rem;" aria-hidden="true">
                        <i class="bi bi-person"></i>
                    </span>
                    <span class="d-none d-sm-inline small fw-semibold">Tamu</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm" aria-labelledby="navbar-user">
                    <li><h6 class="dropdown-header">Mode Sprint 01</h6></li>
                    <li><span class="dropdown-item-text small text-muted d-block" style="max-width: 16rem;">Autentikasi dan hak akses akan tersedia pada Sprint 03&ndash;04.</span></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                    <li><a class="dropdown-item" href="{{ route('health') }}" target="_blank" rel="noopener"><i class="bi bi-heart-pulse me-2"></i>Health Check</a></li>
                </ul>
            </li>
        </ul>
    </div>
</nav>
