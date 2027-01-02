<nav aria-label="Jenis laporan" class="if-report-tabs">
    @foreach(['kehadiran'=>'Kehadiran','penugasan'=>'Penugasan','supel'=>'Hasil Supel','jurnal'=>'Jurnal Harian'] as $key=>$label)
        <a href="{{ $key==='kehadiran' ? route(auth()->user()->role->value.'.rekap.index') : route(auth()->user()->role->value.'.rekap.laporan',$key) }}"
           @if($key===$tab) aria-current="page" @endif
           class="if-report-tab">{{ $label }}</a>
    @endforeach
</nav>
