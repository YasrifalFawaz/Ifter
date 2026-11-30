@php
    $isModule = fn (string $name): bool => request()->routeIs('staff.module') && request()->route('module') === $name;
@endphp

<p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
    Menu Staff Sekolah
</p>

<a
    href="{{ route('staff.dashboard') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('staff.dashboard') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Dashboard</span>
</a>

<a
    href="{{ route('staff.module', 'penugasan') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $isModule('penugasan') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Penugasan</span>
</a>

<a
    href="{{ route('staff.module', 'pemeriksaan-jurnal') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $isModule('pemeriksaan-jurnal') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Pemeriksaan Jurnal</span>
</a>

<a
    href="{{ route('staff.module', 'presensi') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $isModule('presensi') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Presensi / Kehadiran</span>
</a>

<a
    href="{{ route('staff.module', 'rekap-laporan') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $isModule('rekap-laporan') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Rekap &amp; Laporan</span>
</a>
