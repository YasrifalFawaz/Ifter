<a href="{{ route($destination) }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>
    @include('layouts.icon')
    <span>{{ $label }}</span>
</a>
