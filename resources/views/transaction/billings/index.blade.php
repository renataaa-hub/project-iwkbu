@extends('layouts.app')

@section('title', 'Daftar Tagihan IWKBU')
@section('page-title', 'Daftar Tagihan IWKBU')

@section('breadcrumb')
    <li class="breadcrumb-item active">Transaksi</li>
    <li class="breadcrumb-item active">Tagihan</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <div class="d-flex justify-content-between align-items-center">
                    <h3 class="card-title fw-semibold">Daftar Seluruh Tagihan</h3>
                    <div class="d-flex align-items-center">
                        <select id="filterBillingStatus" class="form-control form-control-sm mr-2" style="width: 180px;">
                            <option value="">Semua Status</option>
                            <option value="PAID">Lunas</option>
                            <option value="UNPAID">Belum Lunas</option>
                            <option value="PARTIAL">Bayar Sebagian</option>
                        </select>
                        <button type="button" id="btnApplyFilter" class="btn btn-secondary btn-sm mr-3" style="margin-right: 15px;">
                            Terapkan
                        </button>
                        @can('billings.create')
                            <a href="{{ route('transaction.billings.create') }}" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus me-1"></i> Buat Tagihan Baru
                            </a>
                        @endcan
                    </div>
                </div>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="billing-table" :url="route('transaction.billings.index')" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => false, 'searchable' => false],
                    ['data' => 'billing_number', 'name' => 'billing_number', 'label' => 'No. Tagihan', 'width' => '15%'],
                    ['data' => 'company.name', 'name' => 'company.name', 'label' => 'Perusahaan', 'width' => '20%'],
                    ['data' => 'period', 'name' => 'generated_at', 'label' => 'Tanggal Tagihan', 'width' => '10%', 'searchable' => false],
                    ['data' => 'total_amount', 'name' => 'total_amount', 'label' => 'Total', 'width' => '10%', 'class' => 'text-end'],
                    ['data' => 'outstanding_amount', 'name' => 'outstanding_amount', 'label' => 'Sisa Tagihan', 'width' => '10%', 'class' => 'text-end'],
                    ['data' => 'status', 'name' => 'status', 'label' => 'Status', 'width' => '10%', 'class' => 'text-center'],
                    ['data' => 'action', 'name' => 'action', 'label' => 'Aksi', 'width' => '10%', 'orderable' => false, 'searchable' => false, 'class' => 'text-center']
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Append extra data to DataTables request
    window.datatableDataCallback_billing_table = function(d) {
        d.status = $('#filterBillingStatus').val();
    };

    $('#btnApplyFilter').click(function() {
        $('#billing-table').DataTable().ajax.reload();
    });
</script>
@endpush
