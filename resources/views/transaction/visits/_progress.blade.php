@php
    $checks = [
        ['done' => $visit->letter_created_at !== null, 'label' => 'SPK'],
        ['done' => $visit->signed_letter_path !== null, 'label' => 'SPK TTD'],
        ['done' => $visit->photos_count > 0, 'label' => 'Foto ' . $visit->photos_count],
    ];
@endphp
<div class="d-flex flex-wrap" style="gap: 4px;">
    @foreach($checks as $check)
        <span class="badge {{ $check['done'] ? 'bg-success' : 'bg-light text-muted border' }}">
            <i class="fas {{ $check['done'] ? 'fa-check' : 'fa-minus' }} me-1"></i>{{ $check['label'] }}
        </span>
    @endforeach
    <span class="badge {{ $visit->vehicles_count > 0 && $visit->remarked_count === $visit->vehicles_count ? 'bg-success' : 'bg-info' }}">
        Keterangan {{ $visit->remarked_count }}/{{ $visit->vehicles_count }}
    </span>
</div>
