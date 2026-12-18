@extends('layouts.app')

@section('title', 'Data Penagihan Selesai')
@section('page-title', 'Data Penagihan Selesai')

@section('breadcrumb')
    <li class="breadcrumb-item active">Penagihan</li>
    <li class="breadcrumb-item active">Data Selesai</li>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <x-card>
            <x-slot name="header">
                <h3 class="card-title fw-semibold mb-1">Kunjungan Penagihan yang Telah Selesai</h3>
                <small class="text-muted d-block">
                    Hasil input petugas. Unduh <strong>PDF</strong> untuk mendapatkan ringkasan, SPK bertanda tangan, dan foto kunjungan dalam satu file.
                </small>
            </x-slot>

            <div class="table-responsive">
                <x-datatable id="completed-table" :url="route('transaction.visits.completed')" :default-order="[[4, 'desc']]" :columns="[
                    ['data' => 'DT_RowIndex', 'name' => 'id', 'label' => 'No', 'width' => '5%', 'searchable' => false],
                    ['data' => 'company_name', 'name' => 'company_name', 'label' => 'Perusahaan', 'width' => '24%', 'orderable' => false],
                    ['data' => 'billing_number', 'name' => 'billing_number', 'label' => 'No. Tagihan', 'width' => '13%', 'orderable' => false],
                    ['data' => 'letter_number', 'name' => 'letter_number', 'label' => 'No. SPK', 'width' => '16%'],
                    ['data' => 'completed_at', 'name' => 'completed_at', 'label' => 'Selesai', 'width' => '12%', 'searchable' => false],
                    ['data' => 'progress', 'name' => 'progress', 'label' => 'Hasil', 'width' => '18%', 'orderable' => false, 'searchable' => false],
                    ['data' => 'action', 'name' => 'action', 'label' => 'Aksi', 'width' => '12%', 'orderable' => false, 'searchable' => false, 'class' => 'text-center'],
                ]">
                </x-datatable>
            </div>
        </x-card>
    </div>
</div>
@endsection
