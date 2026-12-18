{{-- Keterangan filter drill-down (Cabang → Perusahaan → Kendaraan). $filters: [label => nilai], $resetUrl: tanpa filter --}}
@if(collect($filters)->filter()->isNotEmpty())
    <div class="alert alert-info d-flex flex-wrap align-items-center py-2 mb-3" style="gap: 8px;">
        <i class="fas fa-filter"></i>
        @foreach(collect($filters)->filter() as $label => $value)
            <span class="badge bg-white text-dark border">{{ $label }}: <strong>{{ $value }}</strong></span>
        @endforeach
        <a href="{{ $resetUrl }}" class="ms-auto fs-sm"><i class="fas fa-times me-1"></i> Tampilkan semua</a>
    </div>
@endif
