@if($rows->total())
    <div class="if-actions">
        @foreach(['pdf' => 'PDF', 'xlsx' => 'Excel'] as $format => $label)
            <a class="if-btn {{ $format === 'pdf' ? 'if-soft' : 'if-secondary' }}" href="{{ route(auth()->user()->role->value.'.rekap.'.$endpoint, ['format' => $format] + $parameters) }}">
                @include('layouts.icon', ['icon' => 'download']) Unduh {{ $label }}
            </a>
        @endforeach
    </div>
@endif
