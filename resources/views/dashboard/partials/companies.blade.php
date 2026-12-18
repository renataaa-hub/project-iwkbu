{{-- Perusahaan penyebab tunggakan beserta alasannya. $companies dari topCompanies(), $branchId opsional --}}
@if($companies->isEmpty())
    <p class="text-muted mb-0">Tidak ada perusahaan yang menunggak.</p>
@else
    <div class="table-responsive">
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
