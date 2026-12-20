{{--
    Rincian tunggakan: umur tunggakan, status kendaraan (penjelas "mengapa"), jenis kendaraan, dan hasil kunjungan.
    Parameter: $key (unik per halaman), $aging, $statuses, $types (opsional), $remarks
--}}
<div class="row">
    <div class="col-lg-4 mb-3">
        <div class="card h-100 mb-0">
            <div class="card-header">Umur Tunggakan</div>
            <div class="card-body">
                <div id="aging-{{ $key }}" style="height: 260px;"></div>
                <small class="text-muted">Jumlah kendaraan menurut lama menunggak sejak akhir masa berlaku.</small>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="card h-100 mb-0">
            <div class="card-header">Status Kendaraan yang Menunggak</div>
            <div class="card-body">
                <div id="status-{{ $key }}" style="height: 260px;"></div>
                <small class="text-muted">Dari kolom status kendaraan di Excel: rusak/cadangan bisa jadi alasan tidak membayar.</small>
            </div>
        </div>
    </div>
    <div class="col-lg-4 mb-3">
        <div class="card h-100 mb-0">
            <div class="card-header">Hasil Kunjungan Lapangan</div>
            <div class="card-body">
                @if($remarks->isEmpty())
                    <p class="text-muted fs-sm mb-0">
                        Belum ada keterangan kendaraan dari petugas. Keterangan diisi di tab <strong>On Going</strong>
                        (sudah bayar, rusak, cadangan, dijual, ubah sifat) dan akan tampil di sini sebagai alasan dari lapangan.
                    </p>
                @else
                    @php $remarkTotal = $remarks->sum('total'); @endphp
                    @foreach($remarks as $row)
                        @php $remark = \App\Enums\VisitVehicleRemark::tryFrom($row->remark); @endphp
                        <div class="mb-2">
                            <div class="d-flex justify-content-between fs-sm">
                                <span>{{ $remark?->label() ?? $row->remark }}</span>
                                <span class="fw-semibold">{{ number_format($row->total, 0, ',', '.') }}</span>
                            </div>
                            <div class="progress" style="height: 6px;">
                                <div class="progress-bar bg-{{ $remark?->badge() ?? 'secondary' }}" style="width: {{ round($row->total / max(1, $remarkTotal) * 100) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
    @if(!empty($types) && $types->isNotEmpty())
        <div class="col-12 mb-3">
            <div class="card mb-0">
                <div class="card-header">Tunggakan per Jenis Kendaraan</div>
                <div class="card-body">
                    <div id="types-{{ $key }}" style="height: 280px;"></div>
                </div>
            </div>
        </div>
    @endif
</div>

@once
    @push('scripts')
    <script>
        // "Rp 1,2 M" / "Rp 566 jt" untuk sumbu grafik
        function formatRupiahShort(val) {
            if (val >= 1e9) return 'Rp ' + (val / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
            if (val >= 1e6) return 'Rp ' + (val / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' jt';
            return formatRupiah(val);
        }
    </script>
    @endpush
@endonce

@push('scripts')
<script>
    (function () {
        new ApexCharts(document.querySelector('#aging-{{ $key }}'), {
            series: @json($aging['series']),
            labels: @json($aging['labels']),
            chart: { type: 'donut', height: 260, fontFamily: 'Chivo' },
            colors: ['#f6e05e', '#ed8936', '#b42318', '#9b2c2c', '#63171b'],
            legend: { position: 'bottom' },
            dataLabels: { enabled: false },
            plotOptions: { pie: { donut: { size: '65%', labels: { show: true, total: { show: true, label: 'Kendaraan', formatter: w => w.globals.seriesTotals.reduce((a, b) => a + b, 0).toLocaleString('id-ID') } } } } },
        }).render();

        new ApexCharts(document.querySelector('#status-{{ $key }}'), {
            series: [{ name: 'Kendaraan', data: @json($statuses->pluck('overdue')->map(fn ($v) => (int) $v)) }],
            chart: { type: 'bar', height: 260, toolbar: { show: false }, fontFamily: 'Chivo' },
            plotOptions: { bar: { horizontal: true, borderRadius: 3, distributed: true, dataLabels: { position: 'top' } } },
            colors: @json($statuses->pluck('status')->map(fn ($s) => $s === 'BEROPERASI' ? '#0067b1' : ($s === 'ARMADA BARU' ? '#1d7a46' : '#d9622b'))),
            xaxis: { categories: @json($statuses->pluck('status')), tickAmount: 3, labels: { formatter: val => Math.round(val).toLocaleString('id-ID') } },
            legend: { show: false },
            dataLabels: { enabled: true, offsetX: 24, formatter: val => val.toLocaleString('id-ID'), style: { fontSize: '11px', colors: ['#14233a'] } },
            tooltip: { y: { formatter: (val, opts) => val.toLocaleString('id-ID') + ' kendaraan · ' + formatRupiah(@json($statuses->pluck('amount')->map(fn ($v) => (float) $v))[opts.dataPointIndex]) } },
            grid: { borderColor: '#e2e8f0', strokeDashArray: 3 },
        }).render();

        @if(!empty($types) && $types->isNotEmpty())
        new ApexCharts(document.querySelector('#types-{{ $key }}'), {
            series: [{ name: 'Estimasi tunggakan', data: @json($types->pluck('amount')->map(fn ($v) => (float) $v)) }],
            chart: { type: 'bar', height: 280, toolbar: { show: false }, fontFamily: 'Chivo' },
            plotOptions: { bar: { borderRadius: 3, columnWidth: '55%' } },
            colors: ['#0067b1'],
            xaxis: { categories: @json($types->pluck('name')), labels: { rotate: -30, trim: true } },
            yaxis: { labels: { formatter: formatRupiahShort } },
            dataLabels: { enabled: false },
            tooltip: { y: { formatter: (val, opts) => formatRupiah(val) + ' · ' + @json($types->pluck('overdue')->map(fn ($v) => (int) $v))[opts.dataPointIndex].toLocaleString('id-ID') + ' kendaraan' } },
            grid: { borderColor: '#e2e8f0', strokeDashArray: 3 },
        }).render();
        @endif
    })();
</script>
@endpush
