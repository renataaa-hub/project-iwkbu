{{-- Perusahaan penyebab tunggakan beserta alasannya. $companies dari topCompanies(), $branchId opsional --}}
@if($companies->isEmpty())
    <p class="text-muted mb-0">Tidak ada perusahaan yang menunggak.</p>
@else
    {{-- HP: daftar kartu, karena tabel 6 kolom tidak muat di layar sempit --}}
    <div class="d-md-none dash-company-list">
        @foreach($companies as $i => $company)
            <div class="dash-company">
                <div class="d-flex justify-content-between align-items-start" style="gap: 10px;">
                    <div class="min-w-0">
                        <span class="text-muted me-1">{{ $i + 1 }}.</span>
                        <a href="{{ route('dashboard.company', array_filter(['company' => $company->company_id, 'branch_id' => $branchId ?? null])) }}" class="fw-semibold">{{ $company->name }}</a>
                        <div class="text-muted fs-xs">Kode PO {{ $company->code }} · {{ $company->share_pct }}% dari total</div>
                    </div>
                    <div class="fw-semibold text-danger text-nowrap">Rp {{ number_format($company->amount, 0, ',', '.') }}</div>
                </div>
                <div class="d-flex justify-content-between fs-xs text-muted mt-2">
                    <span>{{ number_format($company->overdue, 0, ',', '.') }} / {{ number_format($company->fleet, 0, ',', '.') }} kendaraan menunggak</span>
                    <span>rata-rata {{ $company->avg_months }} bln</span>
                </div>
                <div class="progress mt-1" style="height: 4px;">
                    <div class="progress-bar bg-danger" style="width: {{ $company->overdue_pct }}%"></div>
                </div>
                @if(count($company->reasons))
                    <ul class="mb-0 mt-2 ps-3 fs-xs">
                        @foreach($company->reasons as $reason)
                            <li>{{ $reason }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </div>

    <div class="table-responsive d-none d-md-block">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width: 40px">#</th>
                    <th>Perusahaan</th>
                    <th class="text-end">Estimasi Tunggakan</th>
                    <th class="text-end">Menunggak</th>
                    <th class="text-end">Rata-rata</th>
                    <th style="min-width: 280px">Mengapa</th>
                </tr>
            </thead>
            <tbody>
                @foreach($companies as $i => $company)
                    <tr>
                        <td class="text-muted">{{ $i + 1 }}</td>
                        <td>
                            <a href="{{ route('dashboard.company', array_filter(['company' => $company->company_id, 'branch_id' => $branchId ?? null])) }}" class="fw-semibold">{{ $company->name }}</a>
                            <div class="text-muted fs-xs">Kode PO {{ $company->code }} · {{ $company->share_pct }}% dari total</div>
                        </td>
                        <td class="text-end fw-semibold text-danger text-nowrap">Rp {{ number_format($company->amount, 0, ',', '.') }}</td>
                        <td class="text-end text-nowrap">
                            {{ number_format($company->overdue, 0, ',', '.') }} / {{ number_format($company->fleet, 0, ',', '.') }}
                            <div class="progress mt-1" style="height: 4px;">
                                <div class="progress-bar bg-danger" style="width: {{ $company->overdue_pct }}%"></div>
                            </div>
                        </td>
                        <td class="text-end text-nowrap">{{ $company->avg_months }} bln</td>
                        <td>
                            <ul class="mb-0 ps-3 fs-sm">
                                @foreach($company->reasons as $reason)
                                    <li>{{ $reason }}</li>
                                @endforeach
                            </ul>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
