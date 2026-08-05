<div class="card {{ $class ?? '' }}" {{ $attributes }}>
    @if(isset($header) || isset($title))
    <div class="card-header {{ $headerClass ?? '' }}">
        @if(isset($title))
            <h3 class="card-title">{{ $title }}</h3>
        @endif
        
        @if(isset($tools))
            <div class="card-tools">
                {{ $tools }}
            </div>
        @endif
        
        {{ $header ?? '' }}
    </div>
    @endif

    <div class="card-body {{ $bodyClass ?? '' }}">
        {{ $slot }}
    </div>

    @if(isset($footer))
    <div class="card-footer {{ $footerClass ?? '' }}">
        {{ $footer }}
    </div>
    @endif
</div>
