<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — IWKBU Monitoring</title>
    @include('partials.pwa')

    {{-- Google Fonts: Chivo (sama dengan landing page dan halaman login) --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Chivo:wght@400..700&display=swap" rel="stylesheet">

    {{-- AdminLTE 3 + Bootstrap 5 --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">

    {{-- Font Awesome 6 --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    {{-- DataTables --}}
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

    {{-- Select2 --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css">

    {{-- SweetAlert2 --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    {{-- Custom Styles --}}
    <style>
        :root {
            --primary: #1e3a5f;
            --primary-light: #2c5282;
            --primary-dark: #152a45;
            --secondary: #4a6fa5;
            --accent: #2b6cb0;
            --success: #38a169;
            --warning: #d69e2e;
            --danger: #e53e3e;
            --info: #3182ce;
            --sidebar-bg: #1a2332;
            --sidebar-hover: #243346;
            --sidebar-active: #2c5282;
            --body-bg: #f0f2f5;
            --card-bg: #ffffff;
            --text-primary: #1a202c;
            --text-secondary: #4a5568;
            --text-muted: #718096;
            --border-color: #e2e8f0;
        }

        * {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        }

        body {
            font-size: 13px;
            color: var(--text-primary);
            background-color: var(--body-bg);
        }

        /* ===== SIDEBAR ===== */
        .main-sidebar {
            background-color: var(--sidebar-bg) !important;
            border-right: 1px solid rgba(255,255,255,0.05);
        }

        /* Di HP, 100vh ikut menghitung area di balik bilah alamat/navigasi browser sehingga menu
           paling bawah terpotong. Pakai tinggi layar yang terlihat (dvh) dan biarkan menu mengisi sisa ruang. */
        .layout-fixed .main-sidebar {
            height: 100vh;
            height: 100dvh;
            display: flex;
            flex-direction: column;
        }

        /* AdminLTE menaruh logo dengan position: fixed setinggi 57px, padahal logo di sini lebih tinggi
           sehingga menutupi menu pertama. Logo ikut alur flex agar menu dimulai tepat di bawahnya. */
        .layout-navbar-fixed .wrapper .main-sidebar .brand-link {
            position: relative;
            top: auto;
            flex-shrink: 0;
        }

        /* AdminLTE melewati aturan tinggi ini di iOS (@supports not -webkit-touch-callout),
           sehingga di iPhone menu tidak bisa digulir. Ditetapkan ulang untuk semua browser. */
        .layout-fixed .wrapper .main-sidebar .sidebar,
        .layout-navbar-fixed.layout-fixed .wrapper .main-sidebar .sidebar {
            flex: 1 1 auto;
            height: auto;
            margin-top: 0;
            min-height: 0;
            overflow-y: auto;
            padding-bottom: calc(1.5rem + env(safe-area-inset-bottom));
        }

        .main-sidebar .brand-link {
            border-bottom: 1px solid rgba(255,255,255,0.08);
            padding: 16px 20px;
            font-weight: 600;
            font-size: 15px;
            color: #fff !important;
        }

        .main-sidebar .brand-link .brand-text {
            font-weight: 600;
            letter-spacing: -0.01em;
        }

        .main-sidebar .nav-sidebar .nav-item > .nav-link {
            color: #a0aec0;
            padding: 10px 16px;
            margin: 2px 12px;
            border-radius: 8px;
            font-size: 13.5px;
            font-weight: 400;
            transition: all 0.2s;
        }

        .main-sidebar .nav-sidebar .nav-item > .nav-link:hover {
            background-color: var(--sidebar-hover);
            color: #e2e8f0;
        }

        .main-sidebar .nav-sidebar .nav-item > .nav-link.active {
            background-color: var(--sidebar-active);
            color: #fff;
            font-weight: 500;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .main-sidebar .nav-sidebar .nav-item > .nav-link > .nav-icon {
            font-size: 15px;
            width: 24px;
            text-align: center;
            margin-right: 10px;
            color: #718096;
        }

        .main-sidebar .nav-sidebar .nav-item > .nav-link.active > .nav-icon {
            color: #fff;
        }
        
        .sidebar-collapse .main-sidebar:not(:hover) .nav-sidebar .nav-item > .nav-link {
            margin: 4px auto !important;
            padding: 12px 0 !important;
            width: 48px !important;
            text-align: center;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .sidebar-collapse .main-sidebar:not(:hover) .nav-sidebar .nav-item > .nav-link > .nav-icon {
            margin-right: 0 !important;
            margin-left: 0 !important;
        }

        .sidebar-collapse .main-sidebar:not(:hover) .nav-sidebar .nav-item > .nav-link p {
            display: none !important;
        }

        .main-sidebar .nav-header {
            color: #4a5568;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            padding: 20px 24px 8px;
        }

        .main-sidebar .nav-treeview > .nav-item > .nav-link {
            padding: 8px 16px 8px 48px;
            font-size: 13px;
        }

        /* ===== NAVBAR ===== */
        .main-header.navbar {
            background-color: var(--card-bg);
            border-bottom: 1px solid var(--border-color);
            box-shadow: 0 1px 2px rgba(0,0,0,0.02);
            min-height: 60px;
            padding: 0 16px;
        }

        .main-header .nav-link {
            color: var(--text-secondary) !important;
            font-size: 14px;
            padding: 8px 12px;
        }
        
        .main-header .nav-link:focus, .main-header .nav-link:active {
            outline: none;
            box-shadow: none;
            background: transparent;
        }

        /* ===== CONTENT ===== */
        .content-wrapper {
            background-color: var(--body-bg);
        }

        .content-header {
            padding: 20px 20px 12px;
        }

        .content-header h1 {
            font-size: 22px;
            font-weight: 600;
            color: var(--text-primary);
            letter-spacing: -0.01em;
        }

        .breadcrumb {
            font-size: 13px;
            margin-bottom: 0;
            padding: 8px 0;
        }

        .breadcrumb-item a {
            color: var(--accent);
            text-decoration: none;
        }

        .breadcrumb-item.active {
            color: var(--text-muted);
        }

        /* ===== CARDS ===== */
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05), 0 2px 4px -1px rgba(0,0,0,0.03);
            margin-bottom: 24px;
        }

        .card-header {
            background-color: transparent;
            border-bottom: 1px solid var(--border-color);
            padding: 16px 24px;
            font-weight: 600;
            font-size: 15px;
        }

        .card-body {
            padding: 24px;
        }

        .card-footer {
            background-color: #f8fafc;
            border-top: 1px solid var(--border-color);
            padding: 16px 24px;
            border-bottom-left-radius: 12px;
            border-bottom-right-radius: 12px;
        }

        /* ===== STAT CARDS ===== */
        .small-box {
            border-radius: 12px;
            border: none;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            padding-bottom: 4px;
        }

        .small-box .inner {
            padding: 20px;
        }

        .small-box .inner h3 {
            font-size: 28px;
            font-weight: 700;
        }

        .small-box .inner p {
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 0;
        }

        .small-box .icon {
            font-size: 60px;
            opacity: 0.1;
            top: 10px;
            right: 15px;
        }

        .small-box .small-box-footer {
            font-size: 13px;
            padding: 8px;
            background: rgba(0,0,0,0.03);
            color: inherit !important;
            opacity: 0.8;
        }

        /* ===== TABLES ===== */
        .table {
            font-size: 13.5px;
        }

        .table thead th {
            background-color: #f8fafc;
            border-bottom: 2px solid #e2e8f0;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-secondary);
            padding: 14px 16px;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 12px 16px;
            vertical-align: middle;
            border-bottom: 1px solid #edf2f7;
        }

        .table tbody tr:hover {
            background-color: #f8fafc;
        }

        /* ===== BUTTONS ===== */
        .btn {
            font-size: 12.5px;
            font-weight: 500;
            padding: 6px 14px;
            border-radius: 6px;
        }

        .btn-sm {
            font-size: 11.5px;
            padding: 4px 10px;
        }

        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        .btn-primary:hover {
            background-color: var(--primary-light);
            border-color: var(--primary-light);
        }

        /* ===== FORMS ===== */
        .form-control, .form-select {
            font-size: 13px;
            padding: 6px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 2px rgba(43,108,176,0.15);
        }

        .form-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--text-secondary);
            margin-bottom: 4px;
        }

        /* ===== BADGES ===== */
        .badge {
            font-size: 11px;
            font-weight: 500;
            padding: 4px 8px;
            border-radius: 4px;
        }

        /* ===== PAGINATION ===== */
        .pagination {
            font-size: 12px;
        }

        .page-link {
            color: var(--text-secondary);
            border-color: var(--border-color);
            padding: 4px 10px;
        }

        .page-item.active .page-link {
            background-color: var(--primary);
            border-color: var(--primary);
        }

        /* ===== SELECT2 ===== */
        .select2-container--bootstrap-5 .select2-selection {
            font-size: 13px;
            min-height: 34px;
            border-color: var(--border-color);
        }

        /* ===== DATATABLES ===== */
        .dataTables_wrapper {
            padding-top: 8px;
        }
        
        .dataTables_wrapper .row {
            margin-bottom: 16px;
        }

        .dataTables_wrapper .dataTables_length select,
        .dataTables_wrapper .dataTables_filter input {
            font-size: 13.5px;
            border-radius: 6px;
            border: 1px solid var(--border-color);
            padding: 6px 12px;
        }
        
        .dataTables_wrapper .dataTables_filter input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 2px rgba(43,108,176,0.15);
        }

        .dataTables_info {
            font-size: 13px;
            color: var(--text-muted);
            padding-top: 12px !important;
        }

        /* ===== FOOTER ===== */
        .main-footer {
            font-size: 12px;
            padding: 8px 16px;
            border-top: 1px solid var(--border-color);
            background-color: var(--card-bg);
            color: var(--text-muted);
        }

        /* ===== TAMPILAN HP ===== */
        /* Tabel data digeser ke samping (bukan kolom disembunyikan); kontrol cari & halaman tetap di tempat */
        .dataTables_wrapper .dt-row > [class*="col-"] {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* Dropdown dengan pilihan panjang (mis. nama perusahaan) tidak boleh melebarkan halaman */
        select.form-select,
        select.form-control {
            max-width: 100%;
            text-overflow: ellipsis;
        }

        /* Dropdown notifikasi lonceng */
        .main-header .notification-menu {
            width: 320px;
            max-width: calc(100vw - 16px);
            left: auto;
            right: 0;
        }

        /* Toast (mis. "Keterangan tersimpan") muncul di bawah navbar, tidak menutupinya */
        .swal2-container.swal2-top,
        .swal2-container.swal2-top-start,
        .swal2-container.swal2-top-end,
        .swal2-container.swal2-top-left,
        .swal2-container.swal2-top-right {
            top: calc(3.5rem + 1px) !important;
        }

        @media (max-width: 575.98px) {
            /* Di HP dropdown notifikasi selebar layar, tepat di bawah navbar */
            .main-header .notification-menu {
                position: fixed !important;
                top: calc(3.5rem + 1px) !important;
                left: 8px !important;
                right: 8px !important;
                width: auto;
                max-width: none;
            }

            .swal2-container.swal2-top,
            .swal2-container.swal2-top-start,
            .swal2-container.swal2-top-end,
            .swal2-container.swal2-top-left,
            .swal2-container.swal2-top-right {
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                padding: 8px !important;
            }

            .swal2-container .swal2-popup.swal2-toast {
                width: 100% !important;
            }
        }

        @media (max-width: 767.98px) {
            /* Kolom tidak dipadatkan sampai teks pecah per kata; tabel melebar dan bisa digeser */
            .dataTables_wrapper table.dataTable th,
            .dataTables_wrapper table.dataTable td {
                white-space: nowrap;
            }

            .content-header h1 {
                font-size: 1.35rem;
            }
        }

        /* ===== UTILITIES ===== */
        .text-truncate-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .fw-semibold { font-weight: 600; }
        .fs-sm { font-size: 12px; }
        .fs-xs { font-size: 11px; }
    </style>

    {{-- Tema IWKBU Jatim: warna, huruf, kartu, tombol dan badge senada dengan landing page --}}
    <link rel="stylesheet" href="{{ asset('css/theme-jr.css') }}?v={{ filemtime(public_path('css/theme-jr.css')) }}">

    @stack('styles')
</head>

<body class="hold-transition sidebar-mini layout-fixed layout-navbar-fixed">
    <div class="wrapper">

        {{-- Navbar --}}
        @include('layouts.navbar')

        {{-- Sidebar --}}
        @include('layouts.sidebar')

        {{-- Content Wrapper --}}
        <div class="content-wrapper">
            {{-- Content Header --}}
            <div class="content-header">
                <div class="container-fluid">
                    <div class="row align-items-center">
                        <div class="col-sm-6">
                            <h1>@yield('page-title', 'Dashboard')</h1>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-end">
                                <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
                                @yield('breadcrumb')
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Main Content --}}
            <section class="content">
                <div class="container-fluid">
                    {{-- Flash Messages --}}
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
                            <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @foreach(['warning' => 'exclamation-triangle', 'info' => 'info-circle'] as $type => $icon)
                        @if(session($type))
                            <div class="alert alert-{{ $type }} alert-dismissible fade show py-2" role="alert">
                                <i class="fas fa-{{ $icon }} me-1"></i> {{ session($type) }}
                                <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                            </div>
                        @endif
                    @endforeach

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
                            <i class="fas fa-exclamation-circle me-1"></i> {{ session('error') }}
                            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
                            <i class="fas fa-exclamation-triangle me-1"></i>
                            <strong>Terdapat kesalahan:</strong>
                            <ul class="mb-0 mt-1">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close btn-sm" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </section>
        </div>

        {{-- Footer --}}
        @include('layouts.footer')

    </div>

    {{-- jQuery --}}
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    {{-- Bootstrap 5 Bundle --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    {{-- AdminLTE --}}
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

    {{-- DataTables --}}
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>

    {{-- Select2 --}}
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    {{-- SweetAlert2 --}}
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    {{-- ApexCharts --}}
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    {{-- Global JS Configuration --}}
    <script>
        // CSRF Token for AJAX
        // Token CSRF hanya untuk permintaan ke server sendiri; CDN (mis. file bahasa DataTables)
        // menolak header tambahan ini sehingga permintaannya gagal.
        $.ajaxPrefilter(function (options, originalOptions, jqXHR) {
            if (!options.crossDomain) {
                jqXHR.setRequestHeader('X-CSRF-TOKEN', $('meta[name="csrf-token"]').attr('content'));
            }
        });

        // Select2 defaults
        $.fn.select2.defaults.set('theme', 'bootstrap-5');
        $.fn.select2.defaults.set('width', '100%');
        $.fn.select2.defaults.set('placeholder', 'Pilih...');
        $.fn.select2.defaults.set('allowClear', true);

        // SweetAlert2 defaults
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
        });

        // Komponen modal (components/modal.blade.php) merender slot footer di luar form, sehingga tombol submit di footer
        // tidak terhubung ke form. Kirimkan form di badan modal yang sama (tetap dengan validasi browser).
        $(document).on('click', '.modal-footer button[type="submit"]', function (e) {
            if (this.form) return;
            const form = $(this).closest('.modal-content').find('.modal-body form').get(0);
            if (!form) return;
            e.preventDefault();
            form.requestSubmit ? form.requestSubmit() : form.submit();
        });

        // Idempotency: setiap form POST membawa kunci unik. Jika tombol terklik berulang, server hanya
        // memproses kiriman pertama (lihat EnsureIdempotentRequest). Kunci baru dibuat saat halaman dimuat ulang.
        function idempotencyKey() {
            return window.crypto?.randomUUID ? crypto.randomUUID()
                : Date.now().toString(36) + '-' + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);
        }
        function ensureIdempotencyKey(form) {
            if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post' || form.querySelector('input[name="_idempotency_key"]')) return;
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = '_idempotency_key';
            input.value = idempotencyKey();
            form.appendChild(input);
        }
        document.addEventListener('submit', e => ensureIdempotencyKey(e.target), true);
        // form.submit() lewat JS (konfirmasi SweetAlert) tidak memicu event submit
        const nativeSubmit = HTMLFormElement.prototype.submit;
        HTMLFormElement.prototype.submit = function () {
            ensureIdempotencyKey(this);
            return nativeSubmit.call(this);
        };
        $.ajaxPrefilter(function (options) {
            if ((options.type || 'GET').toUpperCase() === 'GET' || options.crossDomain) return;
            options.headers = Object.assign({ 'X-Idempotency-Key': idempotencyKey() }, options.headers);
        });

        // Kunci tombol kirim setelah diklik agar pengguna tahu permintaannya sedang diproses
        $(document).on('submit', 'form', function (e) {
            if (e.isDefaultPrevented() || (this.getAttribute('method') || 'get').toLowerCase() !== 'post' || this.target === '_blank') return;
            const buttons = $(this).find('button[type="submit"]').add(this.id ? $('button[type="submit"][form="' + this.id + '"]') : $());
            buttons.prop('disabled', true).each(function () {
                if (!$(this).find('.submit-spinner').length) {
                    $(this).prepend('<span class="spinner-border spinner-border-sm me-1 submit-spinner" role="status" aria-hidden="true"></span>');
                }
            });
            // Unduhan file tidak berpindah halaman: buka lagi tombolnya setelah beberapa detik
            setTimeout(releaseSubmitButtons, 15000);
        });
        function releaseSubmitButtons() {
            $('.submit-spinner').closest('button').prop('disabled', false).end().remove();
        }
        // Kembali ke halaman lewat tombol Back (bfcache): tombol tidak boleh tetap terkunci
        window.addEventListener('pageshow', releaseSubmitButtons);

        // Confirm delete helper
        function confirmDelete(formId, message = 'Data yang dihapus tidak dapat dikembalikan!') {
            Swal.fire({
                title: 'Konfirmasi Hapus',
                text: message,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e53e3e',
                cancelButtonColor: '#718096',
                confirmButtonText: 'Ya, Hapus',
                cancelButtonText: 'Batal',
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById(formId).submit();
                }
            });
        }

        // Format number to Rupiah
        function formatRupiah(number) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(number);
        }
    </script>

    <script>
        // Tombol "Pasang Aplikasi" (Chrome/Edge Android & desktop)
        (function () {
            let deferredPrompt = null;
            const item = document.getElementById('pwaInstallItem');
            if (!item) return;

            window.addEventListener('beforeinstallprompt', (e) => {
                e.preventDefault();
                deferredPrompt = e;
                item.classList.remove('d-none');
            });
            window.addEventListener('appinstalled', () => item.classList.add('d-none'));

            document.getElementById('pwaInstallBtn').addEventListener('click', async (e) => {
                e.preventDefault();
                if (!deferredPrompt) return;
                deferredPrompt.prompt();
                await deferredPrompt.userChoice;
                deferredPrompt = null;
                item.classList.add('d-none');
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
