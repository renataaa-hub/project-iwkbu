{{-- Navbar --}}
<nav class="main-header navbar navbar-expand navbar-light">
    {{-- Left navbar links --}}
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button">
                <i class="fas fa-bars"></i>
            </a>
        </li>
    </ul>

    {{-- Right navbar links --}}
    <ul class="navbar-nav ml-auto">
        {{-- Pasang aplikasi (PWA); tombol muncul hanya bila browser mendukung pemasangan --}}
        <li class="nav-item d-none" id="pwaInstallItem">
            <a class="nav-link" href="#" id="pwaInstallBtn" title="Pasang aplikasi IWKBU di perangkat ini">
                <i class="fas fa-download"></i><span class="d-none d-sm-inline ms-1">Pasang Aplikasi</span>
            </a>
        </li>

        {{-- Notifications --}}
        <li class="nav-item dropdown">
            <a class="nav-link" data-bs-toggle="dropdown" data-bs-display="static" href="#" title="Notifikasi">
                <i class="far fa-bell"></i>
                <span class="badge bg-danger navbar-badge" id="notification-count" style="display:none;">0</span>
            </a>
            <div class="dropdown-menu dropdown-menu-end notification-menu">
                <div class="dropdown-header d-flex justify-content-between align-items-center px-3 py-2">
                    <span class="fw-semibold">Notifikasi</span>
                    <a href="#" class="fs-xs text-decoration-none">Tandai semua dibaca</a>
                </div>
                <div class="dropdown-divider m-0"></div>
                <div id="notification-list" style="max-height:300px;overflow-y:auto;">
                    <div class="text-center text-muted py-4 fs-sm">Tidak ada notifikasi baru</div>
                </div>
                <div class="dropdown-divider m-0"></div>
                <a href="#" class="dropdown-item text-center fs-sm py-2">Lihat Semua Notifikasi</a>
            </div>
        </li>

        {{-- User Menu --}}
        <li class="nav-item dropdown">
            <a class="nav-link d-flex align-items-center py-1" data-bs-toggle="dropdown" href="#">
                <div class="d-flex align-items-center justify-content-center rounded-circle bg-primary text-white mr-3"
                     style="width: 38px; height: 38px; font-size: 16px; font-weight: 600; line-height: 1;">
                    {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 1)) }}
                </div>
                <div class="d-none d-md-flex flex-column align-items-start text-left ml-1" style="line-height: 1.2;">
                    <span class="font-weight-bold text-dark" style="font-size: 14px;">{{ Auth::user()->name ?? 'User' }}</span>
                    <span class="text-muted mt-1" style="font-size: 12px;">{{ Auth::user()->roles->first()?->name ?? 'User' }}</span>
                </div>
                <i class="fas fa-chevron-down ml-3 text-muted" style="font-size: 10px;"></i>
            </a>
            <div class="dropdown-menu dropdown-menu-right">
                <div class="dropdown-header px-3 py-2">
                    <p class="fw-semibold mb-0 fs-sm">{{ Auth::user()->name ?? 'User' }}</p>
                    <p class="text-muted mb-0 fs-xs">{{ Auth::user()->email ?? '' }}</p>
                </div>
                <div class="dropdown-divider"></div>
                <a href="{{ route('profile.edit') }}" class="dropdown-item fs-sm">
                    <i class="fas fa-user-cog mr-2"></i> Profil Saya
                </a>
                <div class="dropdown-divider"></div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item text-danger fs-sm">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </button>
                </form>
            </div>
        </li>
    </ul>
</nav>
