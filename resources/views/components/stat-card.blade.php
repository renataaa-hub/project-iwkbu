@props(['title', 'value', 'icon', 'color' => 'info', 'link' => '#', 'linkText' => 'Lihat Detail'])

<div class="small-box bg-{{ $color }}">
    <div class="inner">
        <h3>{{ $value }}</h3>
        <p>{{ $title }}</p>
    </div>
    <div class="icon">
        <i class="{{ $icon }}"></i>
    </div>
    <a href="{{ $link }}" class="small-box-footer">
        {{ $linkText }} <i class="fas fa-arrow-circle-right"></i>
    </a>
</div>
