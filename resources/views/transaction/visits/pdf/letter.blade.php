<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>SPK {{ $visit->letter_number }}</title>
    @include('transaction.visits.pdf._style')
</head>
<body>
@php
    $date = fn ($d) => $d?->locale('id')->translatedFormat('d F Y') ?? '-';
    $vehicles = $visit->vehicles;
@endphp

@include('transaction.visits.pdf._kop')

<div class="center" style="margin-bottom: 8px;">
    <p class="doc-title">SURAT PERINTAH KERJA</p>
    <div>Nomor: {{ $visit->letter_number }}</div>
</div>

<p>Yang bertanda tangan di bawah ini, {{ $visit->signer_position }} PT Jasa Raharja Kantor Wilayah Jawa Timur, dengan ini memberikan perintah kepada:</p>

<table class="grid" style="margin-bottom: 10px;">
    <thead>
        <tr><th style="width: 6%;">No</th><th>Nama</th><th style="width: 24%;">NIP / NPP</th><th style="width: 30%;">Jabatan</th></tr>
    </thead>
    <tbody>
        @foreach($visit->officers ?? [] as $i => $officer)
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td>{{ $officer['name'] }}</td>
                <td>{{ $officer['nip'] ?: '-' }}</td>
                <td>{{ $officer['position'] ?: '-' }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<p style="margin-bottom: 4px;">Untuk melaksanakan kunjungan penagihan Iuran Wajib Kendaraan Bermotor Umum (IWKBU) kepada:</p>
<table class="info" style="margin-bottom: 10px;">
    <tr><td style="width: 34%;">Nama Perusahaan</td><td>: <strong>{{ $visit->company?->name }}</strong></td></tr>
    <tr><td>Kode PO</td><td>: {{ $visit->company?->code ?? '-' }}</td></tr>
    <tr><td>Alamat</td><td>: {{ $visit->company?->address ?: '-' }}</td></tr>
    <tr><td>Nomor Tagihan</td><td>: {{ $visit->billing?->billing_number }}</td></tr>
    <tr><td>Jumlah Kendaraan</td><td>: {{ number_format($vehicles->count(), 0, ',', '.') }} unit (rincian terlampir)</td></tr>
    <tr><td>Sisa Tagihan</td><td>: {{ $visit->billing?->formatted_outstanding }}</td></tr>
    <tr><td>Tanggal Kunjungan</td><td>: {{ $date($visit->visit_date) }}</td></tr>
</table>

<p style="margin-bottom: 2px;">Dengan uraian tugas sebagai berikut:</p>
<ol>
    <li>Menyampaikan surat penagihan IWKBU beserta rincian kendaraan kepada pimpinan atau pihak yang berwenang di perusahaan.</li>
    <li>Melakukan verifikasi kondisi setiap kendaraan (beroperasi, sudah bayar, rusak sementara, cadangan, rusak selamanya, dijual, atau ubah sifat).</li>
    <li>Meminta tanda tangan dan stempel perusahaan pada surat ini sebagai bukti kunjungan.</li>
    <li>Mendokumentasikan kunjungan dalam bentuk foto yang memuat tanggal, waktu, dan koordinat lokasi.</li>
    @if($visit->letter_notes)
        <li>{!! nl2br(e($visit->letter_notes)) !!}</li>
    @endif
</ol>

<p>Demikian Surat Perintah Kerja ini dibuat untuk dilaksanakan dengan penuh tanggung jawab.</p>

<table class="sign" style="width: 100%; margin-top: 10px;">
    <tr>
        <td>
            Mengetahui,<br>
            <strong>{{ $visit->company?->name }}</strong>
            <div class="sign-space"></div>
            (..............................................)<br>
            <span class="small muted">Nama, jabatan, tanda tangan &amp; stempel</span>
        </td>
        <td>
            {{ config('iwkbu.visit.letter_city') }}, {{ $date($visit->letter_date) }}<br>
            <strong>{{ $visit->signer_position }}</strong>
            <div class="sign-space"></div>
            <strong style="text-decoration: underline;">{{ $visit->signer_name }}</strong><br>
            @if($visit->signer_nip)<span class="small">NIP {{ $visit->signer_nip }}</span>@endif
        </td>
    </tr>
</table>

<div class="page-break"></div>

<p class="center" style="margin-bottom: 4px;"><strong>LAMPIRAN SURAT PERINTAH KERJA</strong></p>
<p class="center small" style="margin-top: 0;">Nomor: {{ $visit->letter_number }} — {{ $visit->company?->name }}</p>

<table class="grid">
    <thead>
        <tr>
            <th style="width: 5%;">No</th>
            <th style="width: 17%;">Nopol</th>
            <th>Jenis Kendaraan</th>
            <th style="width: 17%;" class="right">Tagihan</th>
            <th style="width: 24%;">Keterangan (diisi saat kunjungan)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($vehicles as $i => $item)
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td>{{ $item->plate_number }}</td>
                <td>{{ $item->vehicle?->vehicleType?->name ?? '-' }}</td>
                <td class="right">{{ $item->billingItem?->formatted_amount ?? '-' }}</td>
                <td></td>
            </tr>
        @endforeach
    </tbody>
</table>
<p class="small muted">Keterangan: Sudah Bayar / Rusak Sementara / Cadangan / Rusak Selamanya / Dijual / Ubah Sifat.</p>
</body>
</html>
