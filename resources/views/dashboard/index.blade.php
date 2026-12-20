@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
<div class="row">
    {{-- Stat Cards --}}
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-white">
            <div class="inner">
                <h3>{{ number_format($totalCompanies, 0, ',', '.') }}</h3>
                <p>Total Perusahaan</p>
            </div>
            <div class="icon">
                <i class="fas fa-industry"></i>
            </div>
            <a href="{{ route('master.companies.index') }}" class="small-box-footer">
                Lihat Detail <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-white">
            <div class="inner">
                <h3>{{ number_format($totalVehicles, 0, ',', '.') }}</h3>
                <p>Total Kendaraan</p>
            </div>
            <div class="icon">
                <i class="fas fa-bus"></i>
            </div>
            <a href="{{ route('master.vehicles.index') }}" class="small-box-footer">
                Lihat Detail <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-white">
            <div class="inner">
                <h3>Rp {{ number_format($totalBilledAllTime, 0, ',', '.') }}</h3>
                <p>Preferensi Pembayaran IWKBU</p>
            </div>
            <div class="icon">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <a href="{{ route('transaction.billings.index') }}" class="small-box-footer">
                Lihat Detail <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-white">
            <div class="inner">
                <h3>{{ $collectionRate }}%</h3>
                <p>Collection Rate</p>
            </div>
            <div class="icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <a href="{{ route('transaction.payments.index') }}" class="small-box-footer">
                Lihat Detail <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
</div>

{{-- ===== Analisis Tunggakan ===== --}}
<div class="d-flex justify-content-between align-items-end flex-wrap mb-2" style="gap: 8px;">
    <div>
        <h5 class="fw-bold mb-0">Analisis Tunggakan IWKBU</h5>
        <small class="text-muted">
            Dihitung dari akhir masa berlaku tiap kendaraan × tarif per bulan, per {{ now()->locale('id')->translatedFormat('d F Y') }}.
            Klik cabang atau perusahaan untuk melihat penyebabnya.
        </small>
    </div>
    <div class="fs-sm">
        <span class="badge bg-warning text-dark">{{ $insight['pipeline']['ongoing'] }} On Going</span>
        <span class="badge bg-success">{{ $insight['pipeline']['completed'] }} Kunjungan selesai</span>
    </div>
</div>

@include('dashboard.partials.kpis', ['overview' => $insight['overview']])

<div class="row">
    <div class="col-lg-7 mb-3">
        <div class="card h-100 mb-0">
            <div class="card-header">Top 10 Cabang dengan Tunggakan Terbesar</div>
            <div class="card-body">
                <div id="chart-branches" style="height: 340px;"></div>
                <small class="text-muted"><i class="fas fa-hand-pointer me-1"></i> Klik batang untuk melihat perusahaan penyebabnya.</small>
            </div>
        </div>
    </div>
    <div class="col-lg-5 mb-3">
        <div class="card h-100 mb-0">
            <div class="card-header">Peringkat Cabang</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0 table-dash">
                        <thead class="table-light">
                            <tr><th class="ps-3">Cabang</th><th class="text-end">Tunggakan</th><th class="text-end pe-3">Menunggak</th></tr>
                        </thead>
                        <tbody>
                            @forelse($insight['branches'] as $branch)
                                <tr>
                                    <td class="ps-3">
                                        @if($branch->branch_id)
                                            <a href="{{ route('dashboard.branch', $branch->branch_id) }}" class="fw-semibold">{{ $branch->name }}</a>
                                        @else
                                            {{ $branch->name }}
                                        @endif
                                        <div class="text-muted fs-xs">{{ $branch->companies }} perusahaan · rata-rata {{ $branch->avg_months }} bln</div>
                                    </td>
                                    <td class="text-end text-danger fw-semibold text-nowrap">Rp {{ number_format($branch->amount, 0, ',', '.') }}</td>
                                    <td class="text-end pe-3 text-nowrap">{{ $branch->overdue_pct }}%<div class="text-muted fs-xs">{{ number_format($branch->overdue, 0, ',', '.') }} kend.</div></td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center text-muted py-3">Tidak ada tunggakan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Top 10 Perusahaan Penyumbang Tunggakan</div>
    <div class="card-body p-0 p-md-2">
        @include('dashboard.partials.companies', ['companies' => $insight['companies']])
    </div>
</div>

@include('dashboard.partials.breakdown', [
    'key' => 'all',
    'aging' => $insight['aging'],
    'statuses' => $insight['statuses'],
    'types' => $insight['types'],
    'remarks' => $insight['remarks'],
])

<h5 class="fw-bold mt-2 mb-2">Tagihan &amp; Pembayaran</h5>

<div class="card mb-4 shadow-sm border-0">
    <div class="card-header bg-white border-bottom-0 pt-3 pb-0">
        <h5 class="mb-0 text-secondary" style="font-size: 1.1rem; font-weight: 600;">
            <i class="fas fa-filter mr-2"></i> Filter Data Pembayaran Berdasarkan Waktu
        </h5>
    </div>
    <div class="card-body">
        <form method="GET" action="{{ route('dashboard') }}" class="row g-3 align-items-end mb-4">
            <div class="col-md-3">
                <label for="start_date" class="form-label text-muted small fw-bold">Dari Tanggal</label>
                <input type="date" class="form-control form-control-sm border-0 bg-light" id="start_date" name="start_date" value="{{ request('start_date') }}">
            </div>
            <div class="col-md-3">
                <label for="end_date" class="form-label text-muted small fw-bold">Sampai Tanggal</label>
                <input type="date" class="form-control form-control-sm border-0 bg-light" id="end_date" name="end_date" value="{{ request('end_date') }}">
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm px-4" style="border-radius: 6px;">Terapkan</button>
                @if(request('start_date') || request('end_date'))
                    <a href="{{ route('dashboard') }}" class="btn btn-light btn-sm ml-2">Reset</a>
                @endif
            </div>
        </form>

        <div class="row mt-3">
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="p-3 bg-light rounded" style="border-left: 4px solid #0067b1;">
                    <p class="text-muted mb-1 small fw-bold text-uppercase">Total Biaya Tagihan</p>
                    <h4 class="mb-0 fw-bold">Rp {{ number_format($filteredTotalBilled, 0, ',', '.') }}</h4>
                    <small class="text-secondary">(Total Lunas & Belum Lunas)</small>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="p-3 bg-light rounded" style="border-left: 4px solid #1d7a46;">
                    <p class="text-muted mb-1 small fw-bold text-uppercase">Biaya Sudah Dibayarkan</p>
                    <h4 class="mb-0 fw-bold text-success">Rp {{ number_format($filteredTotalPaid, 0, ',', '.') }}</h4>
                    <small class="text-success fw-bold">{{ $filteredPaidPercentage }}% <span class="text-secondary fw-normal">dari total</span></small>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="p-3 bg-light rounded" style="border-left: 4px solid #b42318;">
                    <p class="text-muted mb-1 small fw-bold text-uppercase">Biaya Belum Dibayarkan</p>
                    <h4 class="mb-0 fw-bold text-danger">Rp {{ number_format($filteredTotalOutstanding, 0, ',', '.') }}</h4>
                    <small class="text-danger fw-bold">{{ $filteredOutstandingPercentage }}% <span class="text-secondary fw-normal">dari total</span></small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    {{-- Outstanding Chart --}}
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Trend Pembayaran & Outstanding</span>
                <div>
                    <form method="GET" action="{{ route('dashboard') }}" id="trend-form" class="m-0 p-0">
                        @if(request('start_date'))
                            <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                        @endif
                        @if(request('end_date'))
                            <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                        @endif
                        <select class="form-select form-select-sm" name="trend_year" onchange="document.getElementById('trend-form').submit();" style="width:auto;display:inline-block;">
                            @foreach($availableYears as $year)
                                <option value="{{ $year }}" {{ $currentYear == $year ? 'selected' : '' }}>{{ $year }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </div>
            <div class="card-body">
                <div id="chart-trend" style="height:300px;"></div>
            </div>
        </div>
    </div>

    {{-- Collection Summary --}}
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                Ringkasan Keseluruhan
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr>
                            <td class="ps-3">Total Tagihan</td>
                            <td class="text-end pe-3 fw-semibold">Rp {{ number_format($sudahBayarAllTime + $belumBayarAllTime, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="ps-3">Sudah Bayar</td>
                            <td class="text-end pe-3 fw-semibold text-success">Rp {{ number_format($sudahBayarAllTime, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="ps-3">Belum Bayar</td>
                            <td class="text-end pe-3 fw-semibold text-danger">Rp {{ number_format($belumBayarAllTime, 0, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td class="ps-3">Outstanding</td>
                            <td class="text-end pe-3 fw-semibold text-warning">Rp {{ number_format($belumBayarAllTime, 0, ',', '.') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                Outstanding per Perusahaan (Top 5)
            </div>
            <div class="card-body">
                <div id="chart-outstanding" style="height:200px;"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Placeholder charts - akan diisi data dari DashboardService
    var trendOptions = {
        series: [{
            name: 'Tagihan',
            data: @json($trendTagihan)
        }, {
            name: 'Terbayar',
            data: @json($trendTerbayar)
        }],
        chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'Chivo' },
        colors: ['#b42318', '#1d7a46'],
        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.2, opacityTo: 0.05, stops: [0, 100] } },
        stroke: { curve: 'smooth', width: 2 },
        xaxis: { categories: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'] },
        yaxis: { labels: { formatter: formatRupiahShort } },
        dataLabels: { enabled: false },
        tooltip: { y: { formatter: function(val) { return formatRupiah(val); } } },
        legend: { position: 'top' },
        grid: { borderColor: 'rgba(20,35,58,.10)', strokeDashArray: 3 }
    };
    new ApexCharts(document.querySelector("#chart-trend"), trendOptions).render();

    var outstandingOptions = {
        series: @json($topOutstandingSeries),
        chart: { type: 'donut', height: 200, fontFamily: 'Chivo' },
        labels: @json($topOutstandingLabels),
        colors: ['#b42318', '#d9622b', '#e0a43a', '#2f8f83', '#0067b1'],
        legend: { show: false },
        plotOptions: { pie: { donut: { size: '70%', labels: { show: true, value: { formatter: function (v) { return formatRupiahShort(+v); } }, total: { show: true, label: 'Total', formatter: function (w) { return formatRupiahShort(w.globals.seriesTotals.reduce(function (a, b) { return a + b; }, 0)); } } } } } }
    };
    new ApexCharts(document.querySelector("#chart-outstanding"), outstandingOptions).render();

    // Top 10 cabang: klik batang untuk drill-down ke perusahaan penyebabnya
    var branchUrls = @json($insight['branches']->map(fn ($b) => $b->branch_id ? route('dashboard.branch', $b->branch_id) : null));
    new ApexCharts(document.querySelector('#chart-branches'), {
        series: [{ name: 'Estimasi tunggakan', data: @json($insight['branches']->pluck('amount')) }],
        chart: {
            type: 'bar', height: 340, toolbar: { show: false }, fontFamily: 'Chivo',
            events: { dataPointSelection: function (e, ctx, opts) { var url = branchUrls[opts.dataPointIndex]; if (url) window.location.href = url; } },
        },
        plotOptions: { bar: { horizontal: true, borderRadius: 3, barHeight: '65%' } },
        colors: ['#b42318'],
        xaxis: { categories: @json($insight['branches']->pluck('name')), labels: { formatter: formatRupiahShort } },
        yaxis: { labels: { maxWidth: 140, formatter: function (v) { return window.innerWidth < 576 ? String(v).replace(/^CABANG /, '') : v; } } },
        dataLabels: { enabled: true, formatter: formatRupiahShort, style: { fontSize: '11px' } },
        responsive: [{ breakpoint: 576, options: { dataLabels: { enabled: false }, xaxis: { tickAmount: 2 } } }],
        tooltip: { y: { formatter: function (val, opts) {
            var b = @json($insight['branches']->map(fn ($b) => ['overdue' => $b->overdue, 'pct' => $b->overdue_pct, 'companies' => $b->companies]))[opts.dataPointIndex];
            return formatRupiah(val) + ' · ' + b.overdue.toLocaleString('id-ID') + ' kendaraan (' + b.pct + '%) · ' + b.companies + ' perusahaan';
        } } },
        grid: { borderColor: 'rgba(20,35,58,.10)', strokeDashArray: 3 },
        states: { hover: { filter: { type: 'darken', value: 0.85 } } },
    }).render();
</script>
@endpush
