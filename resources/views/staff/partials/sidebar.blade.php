<p class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
    Menu Staff Sekolah
</p>

<a
    href="{{ route('staff.dashboard') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('staff.dashboard') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Statistik Dashboard</span>
</a>

<a
    href="{{ route('staff.penugasan.index') }}"
    class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ request()->routeIs('staff.penugasan.*') ? 'bg-white/15 text-white' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}"
>
    <span>Penugasan</span>
</a>
