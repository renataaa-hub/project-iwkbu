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
                <p>Prefensi Pembayaran IWKBU</p>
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
                <div class="p-3 bg-light rounded" style="border-left: 4px solid #63b3ed;">
                    <p class="text-muted mb-1 small fw-bold text-uppercase">Total Biaya Tagihan</p>
                    <h4 class="mb-0 fw-bold">Rp {{ number_format($filteredTotalBilled, 0, ',', '.') }}</h4>
                    <small class="text-secondary">(Total Lunas & Belum Lunas)</small>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="p-3 bg-light rounded" style="border-left: 4px solid #48bb78;">
                    <p class="text-muted mb-1 small fw-bold text-uppercase">Biaya Sudah Dibayarkan</p>
                    <h4 class="mb-0 fw-bold text-success">Rp {{ number_format($filteredTotalPaid, 0, ',', '.') }}</h4>
                    <small class="text-success fw-bold">{{ $filteredPaidPercentage }}% <span class="text-secondary fw-normal">dari total</span></small>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-3">
                <div class="p-3 bg-light rounded" style="border-left: 4px solid #f56565;">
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
        chart: { type: 'area', height: 300, toolbar: { show: false }, fontFamily: 'Inter' },
        colors: ['#e53e3e', '#38a169'],
        fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.2, opacityTo: 0.05, stops: [0, 100] } },
        stroke: { curve: 'smooth', width: 2 },
        xaxis: { categories: ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'] },
        yaxis: { labels: { formatter: function(val) { return formatRupiah(val); } } },
        tooltip: { y: { formatter: function(val) { return formatRupiah(val); } } },
        legend: { position: 'top' },
        grid: { borderColor: '#e2e8f0', strokeDashArray: 3 }
    };
    new ApexCharts(document.querySelector("#chart-trend"), trendOptions).render();

    var outstandingOptions = {
        series: @json($topOutstandingSeries),
        chart: { type: 'donut', height: 200, fontFamily: 'Inter' },
        labels: @json($topOutstandingLabels),
        colors: ['#e53e3e', '#dd6b20', '#d69e2e', '#319795', '#3182ce'],
        legend: { show: false },
        plotOptions: { pie: { donut: { size: '70%', labels: { show: true, total: { show: true, label: 'Total', formatter: function() { return 'Rp 0'; } } } } } }
    };
    new ApexCharts(document.querySelector("#chart-outstanding"), outstandingOptions).render();
</script>
@endpush
