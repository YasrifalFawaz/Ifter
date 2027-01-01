@php
    $isModule = fn (string $name): bool => request()->routeIs('guru.module') && request()->route('module') === $name;
@endphp

<p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
    Menu Guru
</p>

<a
    href="{{ route('guru.dashboard') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('guru.dashboard') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Dashboard</span>
</a>

<a
    href="{{ route('guru.jurnal-harian.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('guru.jurnal-harian.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Jurnal Harian</span>
</a>

<a
    href="{{ route('guru.bahan-ajar.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('guru.bahan-ajar.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Upload Bahan Ajar</span>
</a>

<a
    href="{{ route('guru.penugasan-tambahan.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('guru.penugasan-tambahan.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Penugasan Tambahan</span>
</a>

<a
    href="{{ route('guru.anekdot.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('guru.anekdot.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Catatan Anekdot</span>
</a>

<a
    href="{{ route('guru.presensi.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('guru.presensi.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Presensi / Kehadiran</span>
</a>

<a
    href="{{ route('guru.rekap.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('guru.rekap.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Rekap &amp; Laporan</span>
</a>
