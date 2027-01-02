<a class="if-metric" href="{{ $url }}">
    <div>@include('layouts.icon') {{ $label }} @include('layouts.icon', ['icon' => 'right'])</div>
    @isset($total)
        <strong aria-hidden="true">{{ $value }} <span>/ {{ $total }} {{ $unit }}</span></strong>
        <span class="sr-only">{{ $value }} / {{ $total }} {{ $unit }}</span>
    @else
        <strong>{{ $value }}</strong>
    @endisset
    @isset($total)
        <div class="if-track if-{{ $icon }}" aria-hidden="true">
            <span style="width: {{ $total ? round(100 * $value / $total, 2) : 0 }}%"></span>
        </div>
    @endisset
    <small>{{ $description }}</small>
</a>
