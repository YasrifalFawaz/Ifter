<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }} SDN 115 Turangga</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="if-app">
    <a class="if-skip" href="#content">Lewati navigasi</a>
    <div class="if-shade" data-sidebar-backdrop hidden></div>
    <aside id="navigation" class="if-side" data-sidebar aria-label="Menu utama">
        <div class="if-row">
            <a class="if-brand" href="{{ route(auth()->user()->role->dashboardRoute()) }}">
                @include('layouts.icon', ['icon' => 'book']) {{ config('app.name') }}
            </a>
            <button type="button" class="if-menu" data-sidebar-close aria-label="Tutup menu">
                @include('layouts.icon', ['icon' => 'close'])
            </button>
        </div>
        <nav aria-label="Navigasi utama">
            <p>{{ auth()->user()->role->label() }}</p>
            @include(auth()->user()->role->value . '.partials.sidebar')
        </nav>
        <div class="if-bottom">
            @include('layouts.nav-link', ['destination' => 'settings.index', 'pattern' => 'settings.*', 'icon' => 'settings', 'label' => 'Pengaturan'])
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">@include('layouts.icon', ['icon' => 'logout']) Keluar</button>
            </form>
        </div>
    </aside>
    <div class="if-work">
        <header class="if-header">
            <div class="if-row">
                <button type="button" class="if-menu" data-sidebar-open aria-expanded="false" aria-controls="navigation" aria-label="Buka menu">
                    @include('layouts.icon', ['icon' => 'menu'])
                </button>
                <div class="if-school">@include('layouts.icon', ['icon' => 'school']) SDN 115 Turangga</div>
                <a class="if-account" href="{{ route('settings.index') }}" aria-label="Pengaturan akun {{ auth()->user()->name }}">
                    <span>{{ auth()->user()->name }}<small>{{ auth()->user()->role->label() }}</small></span>
                    <span class="if-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 2)) }}</span>
                </a>
            </div>
        </header>
        <main id="content" class="if-content" tabindex="-1">
            @yield('back')
            <div class="if-row if-title">
                <div>
                    <h1>@yield('title')</h1>
                    @hasSection('subtitle')<p>@yield('subtitle')</p>@endif
                </div>
                @yield('action')
            </div>
            @yield('content')
        </main>
    </div>
</body>
</html>
