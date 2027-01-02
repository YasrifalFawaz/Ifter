<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }} SDN 115 Turangga</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="if-app if-auth">
    <main>
        <div class="if-brand">@include('layouts.icon', ['icon' => 'book']) {{ config('app.name') }}</div>
        <p>SDN 115 Turangga</p>
        <section class="if-panel if-pad">
            <h1>@yield('title')</h1>
            <p>@yield('subtitle')</p>
            @include('layouts.messages')
            @yield('content')
        </section>
        @unless(request()->routeIs('login', 'home'))
            <a class="if-btn if-soft" href="{{ route('login') }}">@include('layouts.icon', ['icon' => 'back']) Kembali ke halaman masuk</a>
        @endunless
    </main>
</body>
</html>
