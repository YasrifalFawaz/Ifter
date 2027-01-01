<nav aria-label="Jenis laporan" class="grid grid-cols-2 gap-3 border-b border-slate-200 text-sm font-semibold sm:flex sm:gap-7">
    @foreach(['kehadiran'=>'Kehadiran','penugasan'=>'Penugasan','supel'=>'Hasil Supel','jurnal'=>'Jurnal Harian'] as $key=>$label)
        <a href="{{ $key==='kehadiran' ? route(auth()->user()->role->value.'.rekap.index') : route(auth()->user()->role->value.'.rekap.laporan',$key) }}"
           @if($key===$tab) aria-current="page" @endif
           class="border-b-2 pb-3 {{ $key===$tab ? 'border-school-crimson text-school-crimson' : 'border-transparent text-slate-500 hover:text-school-navy' }}">{{ $label }}</a>
    @endforeach
</nav>
