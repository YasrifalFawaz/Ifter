@php
    $isModule = fn (string $name): bool => request()->routeIs('kepsek.module') && request()->route('module') === $name;
@endphp

<p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
    Menu Kepala Sekolah
</p>

<a
    href="{{ route('kepsek.dashboard') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('kepsek.dashboard') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Dashboard</span>
</a>

<a
    href="{{ route('kepsek.presensi.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('kepsek.presensi.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Presensi Saya</span>
</a>

<a
    href="{{ route('pegawai.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('pegawai.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Data Pegawai</span>
</a>

<p class="px-3 pt-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
    Program &amp; Jadwal
</p>

<a
    href="{{ route('jadwal-supervisi.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('jadwal-supervisi.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Jadwal Supervisi</span>
</a>

<a
    href="{{ route('penugasan.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('penugasan.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Penugasan</span>
</a>

<p class="px-3 pt-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
    Supervisi &amp; Audit
</p>

<a
    href="{{ route('kepsek.pelaksanaan-supel.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('kepsek.pelaksanaan-supel.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Pelaksanaan Supel</span>
</a>

<a
    href="{{ route('kepsek.dokumen-guru.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('kepsek.dokumen-guru.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Dokumen Guru</span>
</a>

<a
    href="{{ route('kepsek.anekdot.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('kepsek.anekdot.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Catatan Anekdot</span>
</a>

<a
    href="{{ route('kepsek.rekap.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('kepsek.rekap.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Rekap &amp; Laporan</span>
</a>

<a
    href="{{ route('kepsek.arsip.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('kepsek.arsip.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Arsip</span>
</a>
