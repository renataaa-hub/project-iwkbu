@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')
<div class="row">
    {{-- Stat Cards --}}
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-white">
            <div class="inner">
                <h3>0</h3>
                <p>Total Perusahaan</p>
            </div>
            <div class="icon">
                <i class="fas fa-industry"></i>
            </div>
            <a href="#" class="small-box-footer">
                Lihat Detail <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-white">
            <div class="inner">
                <h3>0</h3>
                <p>Total Kendaraan</p>
            </div>
            <div class="icon">
                <i class="fas fa-bus"></i>
            </div>
            <a href="#" class="small-box-footer">
                Lihat Detail <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-white">
            <div class="inner">
                <h3>Rp 0</h3>
                <p>Total Tagihan Bulan Ini</p>
            </div>
            <div class="icon">
                <i class="fas fa-file-invoice-dollar"></i>
            </div>
            <a href="#" class="small-box-footer">
                Lihat Detail <i class="fas fa-arrow-circle-right"></i>
            </a>
        </div>
    </div>
    <div class="col-lg-3 col-md-6">
        <div class="small-box bg-white">
            <div class="inner">
                <h3>0%</h3>
                <p>Collection Rate</p>
            </div>
            <div class="icon">
                <i class="fas fa-chart-line"></i>
            </div>
            <a href="#" class="small-box-footer">
                Lihat Detail <i class="fas fa-arrow-circle-right"></i>
            </a>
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
                    <select class="form-select form-select-sm" style="width:auto;display:inline-block;">
                        <option>{{ date('Y') }}</option>
                    </select>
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
                Ringkasan Bulan Ini
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <tbody>
                        <tr>
                            <td class="ps-3">Total Tagihan</td>
                            <td class="text-end pe-3 fw-semibold">Rp 0</td>
                        </tr>
                        <tr>
                            <td class="ps-3">Sudah Bayar</td>
                            <td class="text-end pe-3 fw-semibold text-success">Rp 0</td>
                        </tr>
                        <tr>
                            <td class="ps-3">Belum Bayar</td>
                            <td class="text-end pe-3 fw-semibold text-danger">Rp 0</td>
                        </tr>
                        <tr>
                            <td class="ps-3">Outstanding</td>
                            <td class="text-end pe-3 fw-semibold text-warning">Rp 0</td>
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
            data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
        }, {
            name: 'Terbayar',
            data: [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]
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
        series: [0],
        chart: { type: 'donut', height: 200, fontFamily: 'Inter' },
        labels: ['Tidak ada data'],
        colors: ['#e2e8f0'],
        legend: { show: false },
        plotOptions: { pie: { donut: { size: '70%', labels: { show: true, total: { show: true, label: 'Total', formatter: function() { return 'Rp 0'; } } } } } }
    };
    new ApexCharts(document.querySelector("#chart-outstanding"), outstandingOptions).render();
</script>
@endpush
