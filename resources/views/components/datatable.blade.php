@props(['id', 'url' => '', 'columns' => []])

<table id="{{ $id }}" class="table table-bordered table-striped table-hover w-100 {{ $attributes->get('class') }}">
    <thead>
        <tr>
            @foreach($columns as $col)
                <th width="{{ $col['width'] ?? 'auto' }}" class="{{ $col['class'] ?? '' }}">{{ $col['label'] }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        {{ $slot }}
    </tbody>
</table>

@push('scripts')
<script>
    $(function () {
        let tableConfig = {
            responsive: true,
            autoWidth: false,
            language: {
                url: '//cdn.datatables.net/plug-ins/1.13.7/i18n/id.json',
            },
            pageLength: {{ config('iwkbu.pagination.datatable_per_page', 25) }}
        };

        @if($url)
            tableConfig.processing = true;
            tableConfig.serverSide = true;
            tableConfig.ajax = "{{ $url }}";
            tableConfig.columns = [
                @foreach($columns as $col)
                    { 
                        data: '{{ $col['data'] ?? $col['name'] }}', 
                        name: '{{ $col['name'] ?? $col['data'] ?? '' }}',
                        orderable: {{ isset($col['orderable']) ? ($col['orderable'] ? 'true' : 'false') : 'true' }},
                        searchable: {{ isset($col['searchable']) ? ($col['searchable'] ? 'true' : 'false') : 'true' }},
                        className: '{{ $col['class'] ?? '' }}'
                    },
                @endforeach
            ];
        @endif

        $('#{{ $id }}').DataTable(tableConfig);
    });
</script>
@endpush
