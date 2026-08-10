@extends('layouts.app')

@section('title', 'Buat Tagihan Baru')
@section('page-title', 'Buat Tagihan Baru')

@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('transaction.billings.index') }}">Tagihan</a></li>
    <li class="breadcrumb-item active">Buat Baru</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <h3 class="card-title fw-semibold">Formulir Tagihan IWKBU</h3>
            </x-slot>

            <form action="{{ route('transaction.billings.store') }}" method="POST" id="billingForm">
                @csrf
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="company_id" class="form-label">Perusahaan Angkutan <span class="text-danger">*</span></label>
                        <select class="form-select" id="company_id" name="company_id" required>
                            <option value="">-- Pilih Perusahaan --</option>
                            @foreach($companies as $company)
                                <option value="{{ $company->id }}" {{ old('company_id') == $company->id ? 'selected' : '' }}>{{ $company->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="billing_month" class="form-label">Bulan Tagihan <span class="text-danger">*</span></label>
                        <select class="form-select" id="billing_month" name="billing_month" required>
                            @php
                                $months = [
                                    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                                    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                                    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
                                ];
                                $currentMonth = date('n');
                            @endphp
                            @foreach($months as $num => $name)
                                <option value="{{ $num }}" {{ (old('billing_month', $currentMonth) == $num) ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label for="billing_year" class="form-label">Tahun Tagihan <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="billing_year" name="billing_year" value="{{ old('billing_year', date('Y')) }}" required min="2000" max="2100">
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="notes" class="form-label">Catatan Tambahan (Opsional)</label>
                    <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes') }}</textarea>
                </div>

                <hr>
                
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold mb-0">Rincian Kendaraan</h5>
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnSelectAll" disabled>Pilih Semua</button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="bDeselectAll" disabled>Batal Pilih</button>
                    </div>
                </div>

                <div class="alert alert-info d-none" id="loadingVehicles">
                    <i class="fas fa-spinner fa-spin me-2"></i> Memuat data kendaraan...
                </div>

                <div class="alert alert-warning d-none" id="noVehicles">
                    <i class="fas fa-exclamation-triangle me-2"></i> Tidak ada kendaraan aktif untuk perusahaan ini, atau kendaraan belum memiliki tarif.
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="vehiclesTable">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center" style="width: 50px;">
                                    <input class="form-check-input" type="checkbox" id="checkAllVehicles" disabled>
                                </th>
                                <th>Nomor Polisi</th>
                                <th>Trayek / Rute</th>
                                <th class="text-center">Bln Nunggak</th>
                                <th class="text-end">Tarif Tagihan (Rp)</th>
                            </tr>
                        </thead>
                        <tbody id="vehiclesTbody">
                            <tr>
                                <td colspan="5" class="text-center text-muted">Pilih perusahaan terlebih dahulu</td>
                            </tr>
                        </tbody>
                        <tfoot class="table-light d-none" id="vehiclesTfoot">
                            <tr>
                                <th colspan="4" class="text-end">Total Tagihan:</th>
                                <th class="text-end" id="totalAmount">Rp 0</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                @error('vehicle_ids')
                    <div class="text-danger mt-1">{{ $message }}</div>
                @enderror

                <div class="text-end mt-4">
                    <a href="{{ route('transaction.billings.index') }}" class="btn btn-secondary me-2">Batal</a>
                    <button type="submit" class="btn btn-primary" id="btnSubmit" disabled>Generate Tagihan</button>
                </div>
            </form>
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        let currentVehicles = [];

        function formatRupiah(angka) {
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(angka);
        }

        function calculateTotal() {
            let total = 0;
            let selectedCount = 0;
            
            $('.vehicle-checkbox:checked').each(function() {
                total += parseFloat($(this).data('amount'));
                selectedCount++;
            });
            
            $('#totalAmount').text(formatRupiah(total));
            
            // Enable/disable submit button
            $('#btnSubmit').prop('disabled', selectedCount === 0);
            
            // Update master checkall
            let totalCheckboxes = $('.vehicle-checkbox').length;
            if (totalCheckboxes > 0) {
                $('#checkAllVehicles').prop('checked', selectedCount === totalCheckboxes);
            }
        }

        function renderVehicles(vehicles) {
            currentVehicles = vehicles;
            let tbody = $('#vehiclesTbody');
            tbody.empty();
            
            if (vehicles.length === 0) {
                $('#noVehicles').removeClass('d-none');
                $('#vehiclesTfoot').addClass('d-none');
                $('#checkAllVehicles, #btnSelectAll, #bDeselectAll').prop('disabled', true);
                tbody.append('<tr><td colspan="4" class="text-center text-muted">Tidak ada data kendaraan</td></tr>');
                return;
            }
            
            $('#noVehicles').addClass('d-none');
            $('#vehiclesTfoot').removeClass('d-none');
            $('#checkAllVehicles, #btnSelectAll, #bDeselectAll').prop('disabled', false);
            
            let html = '';
            vehicles.forEach(function(v) {
                // If tariff is 0, warn the user
                let isInvalid = v.tariff_amount == 0;
                let trClass = isInvalid ? 'table-danger' : '';
                let checkbox = isInvalid ? 
                    '<i class="fas fa-times text-danger" title="Tarif belum diatur"></i>' : 
                    `<input class="form-check-input vehicle-checkbox" type="checkbox" name="vehicle_ids[]" value="${v.id}" data-amount="${v.tariff_amount}" checked>`;
                
                html += `
                    <tr class="${trClass}">
                        <td class="text-center">${checkbox}</td>
                        <td>${v.plate_number}</td>
                        <td>${v.route}</td>
                        <td class="text-center">${v.arrears_months} Bulan</td>
                        <td class="text-end">${v.tariff_amount_formatted}</td>
                    </tr>
                `;
            });
            
            tbody.html(html);
            calculateTotal();
        }

        function fetchVehicles(companyId) {
            if (!companyId) {
                $('#vehiclesTbody').html('<tr><td colspan="4" class="text-center text-muted">Pilih perusahaan terlebih dahulu</td></tr>');
                $('#vehiclesTfoot').addClass('d-none');
                $('#noVehicles').addClass('d-none');
                $('#checkAllVehicles, #btnSelectAll, #bDeselectAll').prop('disabled', true);
                $('#btnSubmit').prop('disabled', true);
                return;
            }
            
            $('#loadingVehicles').removeClass('d-none');
            $('#vehiclesTbody').html('<tr><td colspan="4" class="text-center"><i class="fas fa-spinner fa-spin"></i> Memuat...</td></tr>');
            $('#checkAllVehicles, #btnSelectAll, #bDeselectAll').prop('disabled', true);
            $('#btnSubmit').prop('disabled', true);
            
            $.ajax({
                url: "{{ route('transaction.billings.get_vehicles') }}",
                type: "GET",
                data: { company_id: companyId },
                success: function(response) {
                    $('#loadingVehicles').addClass('d-none');
                    renderVehicles(response);
                },
                error: function() {
                    $('#loadingVehicles').addClass('d-none');
                    $('#vehiclesTbody').html('<tr><td colspan="4" class="text-center text-danger">Terjadi kesalahan saat memuat data.</td></tr>');
                }
            });
        }

        // On company change
        $('#company_id').on('change', function() {
            fetchVehicles($(this).val());
        });

        // On checkbox change
        $(document).on('change', '.vehicle-checkbox', function() {
            calculateTotal();
        });

        // Master check all
        $('#checkAllVehicles').on('change', function() {
            $('.vehicle-checkbox').prop('checked', $(this).is(':checked'));
            calculateTotal();
        });

        // Button select all
        $('#btnSelectAll').on('click', function() {
            $('.vehicle-checkbox').prop('checked', true);
            calculateTotal();
        });

        // Button deselect all
        $('#bDeselectAll').on('click', function() {
            $('.vehicle-checkbox').prop('checked', false);
            calculateTotal();
        });
        
        // Initial load if validation failed and old input exists
        let oldCompanyId = "{{ old('company_id') }}";
        if (oldCompanyId) {
            fetchVehicles(oldCompanyId);
            // Note: In a perfect world, we would also re-check only the old selected vehicles.
            // For simplicity here, we fetch them and they are checked by default.
        }
    });
</script>
@endpush
