@extends('layouts.app')

@section('title', 'Daftar Pembayaran IWKBU')
@section('page-title', 'Daftar Pembayaran IWKBU')

@section('breadcrumb')
    <li class="breadcrumb-item active">Transaksi</li>
    <li class="breadcrumb-item active">Pembayaran</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <h3 class="card-title fw-semibold">Riwayat & Verifikasi Pembayaran</h3>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="payment-table" :url="route('transaction.payments.index')" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'orderable' => false, 'searchable' => false],
                    ['data' => 'payment_number', 'name' => 'payment_number', 'label' => 'No. Bukti', 'width' => '15%'],
                    ['data' => 'billing_number', 'name' => 'billing.billing_number', 'label' => 'No. Tagihan', 'width' => '15%'],
                    ['data' => 'company_name', 'name' => 'billing.company.name', 'label' => 'Perusahaan', 'width' => '20%'],
                    ['data' => 'payment_date', 'name' => 'payment_date', 'label' => 'Tgl Bayar', 'width' => '10%', 'class' => 'text-center'],
                    ['data' => 'amount', 'name' => 'amount', 'label' => 'Nominal', 'width' => '10%', 'class' => 'text-end'],
                    ['data' => 'status', 'name' => 'status', 'label' => 'Status', 'width' => '10%', 'class' => 'text-center'],
                    ['data' => 'action', 'name' => 'action', 'label' => 'Aksi', 'width' => '15%', 'orderable' => false, 'searchable' => false, 'class' => 'text-center']
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>
@endsection
