{{-- Sidebar --}}
<aside class="main-sidebar elevation-0">
    {{-- Brand Logo --}}
    <a href="{{ route('dashboard') }}" class="brand-link text-decoration-none d-flex align-items-center">
        <img src="{{ asset('images/logo-jr.png') }}" alt="Logo Jasa Raharja" class="ml-1 mr-2" style="width: 32px; height: 32px; object-fit: contain;">
        <span class="brand-text">
            IWKBU
            <small class="d-block" style="font-size:10px; color:#718096; margin-top:-2px;">Monitoring & Penagihan</small>
        </span>
    </a>

    {{-- Sidebar --}}
    <div class="sidebar">
        {{-- Sidebar Menu --}}
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent" data-widget="treeview" role="menu" data-accordion="false">

                {{-- Dashboard --}}
                @can('dashboard.view')
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                @endcan

                {{-- Master Data --}}
                @canany(['branches.view', 'companies.view', 'vehicle-types.view', 'tariffs.view', 'vehicles.view'])
                <li class="nav-header">MASTER DATA</li>

                @can('branches.view')
                <li class="nav-item">
                    <a href="{{ route('master.branches.index') }}" class="nav-link {{ request()->routeIs('master.branches.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-building"></i>
                        <p>Cabang</p>
                    </a>
                </li>
                @endcan

                @can('companies.view')
                <li class="nav-item">
                    <a href="{{ route('master.companies.index') }}" class="nav-link {{ request()->routeIs('master.companies.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-industry"></i>
                        <p>Perusahaan</p>
                    </a>
                </li>
                @endcan

                @can('vehicle-types.view')
                <li class="nav-item">
                    <a href="{{ route('master.vehicle-types.index') }}" class="nav-link {{ request()->routeIs('master.vehicle-types.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-tags"></i>
                        <p>Jenis Kendaraan</p>
                    </a>
                </li>
                @endcan

                @can('tariffs.view')
                <li class="nav-item">
                    <a href="{{ route('master.tariffs.index') }}" class="nav-link {{ request()->routeIs('master.tariffs.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-money-bill-wave"></i>
                        <p>Tarif</p>
                    </a>
                </li>
                @endcan

                @can('vehicles.view')
                <li class="nav-item">
                    <a href="{{ route('master.vehicles.index') }}" class="nav-link {{ request()->routeIs('master.vehicles.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-bus"></i>
                        <p>Kendaraan</p>
                    </a>
                </li>
                @endcan

                @can('documents.view')
                <li class="nav-item">
                    <a href="{{ route('master.documents.index') }}" class="nav-link {{ request()->routeIs('master.documents.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-file-excel"></i>
                        <p>Upload Data Kendaraan</p>
                    </a>
                </li>
                @endcan
                @endcanany

                {{-- Penagihan --}}
                @canany(['billings.view', 'invoices.view', 'visits.view', 'visits.completed'])
                <li class="nav-header">PENAGIHAN</li>

                @can('billings.view')
                <li class="nav-item {{ request()->routeIs('transaction.billings.*') ? 'menu-open' : '' }}">
                    <a href="#" class="nav-link {{ request()->routeIs('transaction.billings.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-file-invoice-dollar"></i>
                        <p>
                            Tagihan
                            <i class="right fas fa-angle-left"></i>
                        </p>
                    </a>
                    <ul class="nav nav-treeview">
                        <li class="nav-item">
                            <a href="{{ route('transaction.billings.index', ['status' => 'UNPAID']) }}" class="nav-link {{ request('status') === 'UNPAID' ? 'active' : '' }}">
                                <i class="far fa-circle nav-icon text-danger"></i>
                                <p>Belum Lunas</p>
                            </a>
                        </li>
                    </ul>
                </li>
                @endcan

                @can('visits.view')
                <li class="nav-item">
                    <a href="{{ route('transaction.visits.ongoing') }}" class="nav-link {{ request()->routeIs('transaction.visits.ongoing') || (request()->routeIs('transaction.visits.*') && request()->route('visit')?->isOngoing()) ? 'active' : '' }}">
                        <i class="nav-icon fas fa-route"></i>
                        <p>
                            On Going
                            @php $ongoingCount = \App\Models\CollectionVisit::ongoing()->count(); @endphp
                            @if($ongoingCount > 0)
                                <span class="badge bg-warning text-dark right">{{ $ongoingCount }}</span>
                            @endif
                        </p>
                    </a>
                </li>
                @endcan

                @can('visits.completed')
                <li class="nav-item">
                    <a href="{{ route('transaction.visits.completed') }}" class="nav-link {{ request()->routeIs('transaction.visits.completed') || (request()->routeIs('transaction.visits.*') && request()->route('visit') && !request()->route('visit')->isOngoing()) ? 'active' : '' }}">
                        <i class="nav-icon fas fa-clipboard-check"></i>
                        <p>Data Selesai</p>
                    </a>
                </li>
                @endcan

                @can('invoices.view')
                {{-- <li class="nav-item">
                    <a href="{{ route('invoices.index') }}" class="nav-link {{ request()->routeIs('invoices.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-file-invoice"></i>
                        <p>Invoice</p>
                    </a>
                </li> --}}
                @endcan
                @endcanany

                {{-- Pembayaran --}}
                @canany(['payments.view', 'payments.verify', 'rekap-pembayaran.view'])
                <li class="nav-header">PEMBAYARAN</li>

                @can('payments.view')
                <li class="nav-item">
                    <a href="{{ route('transaction.payments.index') }}" class="nav-link {{ request()->routeIs('transaction.payments.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-credit-card"></i>
                        <p>Pembayaran</p>
                    </a>
                </li>
                @endcan

                @can('rekap-pembayaran.view')
                <li class="nav-item">
                    <a href="{{ route('transaction.rekap-pembayaran.index') }}" class="nav-link {{ request()->routeIs('transaction.rekap-pembayaran.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-receipt"></i>
                        <p>Rekap Pembayaran</p>
                    </a>
                </li>
                @endcan

                @can('payments.verify')
                {{-- <li class="nav-item">
                    <a href="{{ route('payments.verification.index') }}" class="nav-link {{ request()->routeIs('payments.verification.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-check-double"></i>
                        <p>Verifikasi</p>
                    </a>
                </li> --}}
                @endcan
                @endcanany

                {{-- Laporan --}}
                @can('reports.view')
                {{-- <li class="nav-header">LAPORAN</li>
                <li class="nav-item">
                    <a href="{{ route('reports.index') }}" class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-chart-bar"></i>
                        <p>Laporan</p>
                    </a>
                </li> --}}
                @endcan

                {{-- Import --}}
                @can('imports.execute')
                {{-- <li class="nav-item">
                    <a href="{{ route('imports.index') }}" class="nav-link {{ request()->routeIs('imports.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-file-import"></i>
                        <p>Import Data</p>
                    </a>
                </li> --}}
                @endcan

                {{-- Pengaturan --}}
                @canany(['users.view', 'roles.view', 'audit-logs.view', 'settings.view'])
                <li class="nav-header">PENGATURAN</li>

                @can('users.view')
                <li class="nav-item">
                    <a href="{{ route('setting.users.index') }}" class="nav-link {{ request()->routeIs('setting.users.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-users"></i>
                        <p>Pengguna</p>
                    </a>
                </li>
                @endcan

                @can('roles.view')
                <li class="nav-item">
                    <a href="{{ route('setting.roles.index') }}" class="nav-link {{ request()->routeIs('setting.roles.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-user-shield"></i>
                        <p>Role & Permission</p>
                    </a>
                </li>
                @endcan

                @can('audit-logs.view')
                {{-- <li class="nav-item">
                    <a href="{{ route('audit-logs.index') }}" class="nav-link {{ request()->routeIs('audit-logs.*') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-history"></i>
                        <p>Audit Log</p>
                    </a>
                </li> --}}
                @endcan

                @can('settings.view')
                {{-- <li class="nav-item">
                    <a href="{{ route('settings.general') }}" class="nav-link {{ request()->routeIs('settings.general') ? 'active' : '' }}">
                        <i class="nav-icon fas fa-cog"></i>
                        <p>Pengaturan</p>
                    </a>
                </li> --}}
                @endcan
                @endcanany

            </ul>
        </nav>
    </div>
</aside>
