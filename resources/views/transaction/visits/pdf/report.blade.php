<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Kunjungan {{ $visit->company?->name }}</title>
    @include('transaction.visits.pdf._style')
    <style>
        .photo { max-width: 100%; height: 330px; }
        .photo-block { page-break-inside: avoid; margin-bottom: 10px; text-align: center; }
        .photo-block table { text-align: left; }
        .signed-image { width: 100%; }
    </style>
</head>
<body>
@php
    $tz = config('iwkbu.visit.timezone');
    $tzLabel = config('iwkbu.visit.timezone_label');
    $date = fn ($d) => $d?->locale('id')->translatedFormat('d F Y') ?? '-';
    $dateTime = fn ($d) => $d ? $d->copy()->timezone($tz)->locale('id')->translatedFormat('d F Y H:i') . ' ' . $tzLabel : '-';
    $summaryCounts = $visit->vehicles->groupBy(fn ($v) => $v->remark?->label() ?? 'Belum diberi keterangan')->map->count();
@endphp

@if(in_array('summary', $sections))
    @include('transaction.visits.pdf._kop')

    <div class="center" style="margin-bottom: 14px;">
        <p class="doc-title">LAPORAN KUNJUNGAN PENAGIHAN IWKBU</p>
        <div>SPK Nomor: {{ $visit->letter_number }}</div>
    </div>

    <table class="info" style="width: 100%; margin-bottom: 8px;">
        <tr><td style="width: 32%;">Perusahaan</td><td>: <strong>{{ $visit->company?->name }}</strong> (Kode PO {{ $visit->company?->code ?? '-' }})</td></tr>
        <tr><td>Alamat</td><td>: {{ $visit->company?->address ?: '-' }}</td></tr>
        <tr><td>Nomor Tagihan</td><td>: {{ $visit->billing?->billing_number }}</td></tr>
        <tr><td>Total / Sisa Tagihan</td><td>: {{ $visit->billing?->formatted_total }} / {{ $visit->billing?->formatted_outstanding }}</td></tr>
        <tr><td>Tagihan Dicetak</td><td>: {{ $dateTime($visit->printed_at) }} oleh {{ $visit->printedBy?->name ?? '-' }}</td></tr>
        <tr><td>Tanggal SPK / Kunjungan</td><td>: {{ $date($visit->letter_date) }} / {{ $date($visit->visit_date) }}</td></tr>
        <tr>
            <td>Petugas</td>
            <td>: {{ collect($visit->officers ?? [])->pluck('name')->implode(', ') ?: '-' }}</td>
        </tr>
        <tr><td>Diselesaikan</td><td>: {{ $dateTime($visit->completed_at) }} oleh {{ $visit->completedBy?->name ?? '-' }}</td></tr>
        <tr><td>Catatan Hasil Kunjungan</td><td>: {!! nl2br(e($visit->completion_notes ?: '-')) !!}</td></tr>
    </table>

    <h3>Rekapitulasi Keterangan Kendaraan</h3>
    <table class="grid" style="width: 60%; margin-bottom: 8px;">
        @foreach($summaryCounts as $label => $count)
            <tr><td>{{ $label }}</td><td class="right" style="width: 25%;">{{ $count }} unit</td></tr>
        @endforeach
        <tr><th class="right">Total</th><th class="right">{{ $visit->vehicles->count() }} unit</th></tr>
    </table>

    <h3>Rincian Kendaraan</h3>
    <table class="grid">
        <thead>
            <tr>
                <th style="width: 16%;">Nopol</th>
                <th>Jenis Kendaraan</th>
                <th style="width: 18%;">Keterangan</th>
                <th style="width: 30%;">Catatan Petugas</th>
            </tr>
        </thead>
        <tbody>
            @foreach($visit->vehicles as $item)
                <tr>
                    <td>{{ $item->plate_number }}</td>
                    <td>{{ $item->vehicle?->vehicleType?->name ?? '-' }}</td>
                    <td>{{ $item->remark?->label() ?? '-' }}</td>
                    <td>{{ $item->notes ?: '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endif

@if(in_array('signed', $sections))
    <div class="page-break"></div>
    <h3 class="center" style="margin-top: 0;">SURAT PERINTAH KERJA BERTANDA TANGAN &amp; STEMPEL PERUSAHAAN</h3>
    <p class="center small muted">
        Diunggah {{ $dateTime($visit->signed_letter_uploaded_at) }} oleh {{ $visit->signedLetterUploadedBy?->name ?? '-' }}
    </p>
    @if($signedImage)
        <img src="{{ $signedImage }}" class="signed-image">
    @elseif($signedPdfNotice)
        <p class="center">File SPK bertanda tangan ({{ $visit->signed_letter_name }}) berformat PDF dan tidak dapat digabungkan otomatis.
            Unduh file aslinya dari halaman detail kunjungan.</p>
    @else
        <p class="center">SPK bertanda tangan belum diunggah.</p>
    @endif
@endif

@if(in_array('photos', $sections))
    @if(in_array('summary', $sections) || in_array('signed', $sections))
        <div class="page-break"></div>
    @endif
    <h3 class="center" style="margin-top: 0;">DOKUMENTASI FOTO KUNJUNGAN</h3>
    @forelse($photos as $i => $photo)
        @php $p = $photo['model']; @endphp
        <div class="photo-block">
            @if($photo['src'])<img src="{{ $photo['src'] }}" class="photo">@endif
            <table class="info small" style="width: 100%;">
                <tr><td style="width: 26%;">Foto {{ $i + 1 }}</td><td>: {{ $p->caption ?: '-' }}</td></tr>
                <tr><td>Waktu</td><td>: {{ $p->taken_at ? $p->taken_at->copy()->timezone($tz)->locale('id')->translatedFormat('l, d F Y H:i:s') . ' ' . $tzLabel : '-' }}</td></tr>
                <tr>
                    <td>Koordinat</td>
                    <td>: {{ $p->coordinates_label }}@if($p->accuracy) (±{{ round($p->accuracy) }} m)@endif
                        @if($p->maps_url) — {{ $p->maps_url }}@endif</td>
                </tr>
                <tr><td>Sumber Lokasi</td><td>: {{ $p->location_source_label }} · diunggah oleh {{ $p->uploadedBy?->name ?? '-' }}</td></tr>
            </table>
        </div>
    @empty
        <p class="center">Tidak ada foto kunjungan.</p>
    @endforelse
@endif
</body>
</html>
