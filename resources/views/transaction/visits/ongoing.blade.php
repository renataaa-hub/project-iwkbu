@extends('layouts.app')

@section('title', 'Penagihan On Going')
@section('page-title', 'Penagihan On Going')

@section('breadcrumb')
    <li class="breadcrumb-item active">Penagihan</li>
    <li class="breadcrumb-item active">On Going</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <h3 class="card-title fw-semibold mb-1">Perusahaan dalam Proses Penagihan Lapangan</h3>
                <small class="text-muted d-block">
                    Tagihan yang sudah dicetak otomatis masuk ke sini. Lengkapi SPK, unggah SPK bertanda tangan &amp; stempel,
                    unggah foto kunjungan, isi keterangan per kendaraan, lalu tekan <strong>Selesai</strong>.
                </small>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="ongoing-table" :url="route('transaction.visits.ongoing')" :default-order="[[4, 'desc']]" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'searchable' => false],
                    ['data' => 'company_name', 'name' => 'company_name', 'label' => 'Perusahaan', 'width' => '24%', 'orderable' => false],
                    ['data' => 'billing_number', 'name' => 'billing_number', 'label' => 'No. Tagihan', 'width' => '13%', 'orderable' => false],
                    ['data' => 'vehicles_label', 'name' => 'vehicles_count', 'label' => 'Kendaraan', 'width' => '8%', 'searchable' => false, 'orderable' => false, 'class' => 'text-end'],
                    ['data' => 'printed_at', 'name' => 'printed_at', 'label' => 'Dicetak', 'width' => '12%', 'searchable' => false],
                    ['data' => 'progress', 'name' => 'progress', 'label' => 'Kelengkapan', 'width' => '26%', 'orderable' => false, 'searchable' => false],
                    ['data' => 'action', 'name' => 'action', 'label' => 'Aksi', 'width' => '12%', 'orderable' => false, 'searchable' => false, 'class' => 'text-center'],
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>
@endsection
