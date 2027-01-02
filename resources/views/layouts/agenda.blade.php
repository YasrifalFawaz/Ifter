<section class="if-panel">
    <div class="if-pad"><h2>Agenda supervisi</h2></div>
    @forelse($events as $event)
        <div class="if-entry">
            <time class="if-day" datetime="{{ $event['date']->toAtomString() }}">
                {{ $event['date']->format('d') }}<small>{{ $event['date']->locale('id')->isoFormat('MMM') }}</small>
            </time>
            <div class="min-w-0 flex-1">
                <strong>{{ $principal ? $event['schedule']->guru->name : ucfirst($event['stage']) }}</strong>
                <small>{{ $principal ? ucfirst($event['stage']).' · ' : '' }}Kelas {{ $event['schedule']->kelas }} · {{ $event['date']->format('H:i') }}</small>
            </div>
            @if($principal)
                <a class="if-btn if-soft" aria-label="Buka {{ $event['stage'] }} {{ $event['schedule']->guru->name }}"
                    href="{{ route('kepsek.pelaksanaan-supel.show', [$event['schedule'], 'tahap' => $event['stage']]) }}">
                    @include('layouts.icon', ['icon' => 'right'])
                </a>
            @endif
        </div>
    @empty
        <p class="if-entry">Tidak ada agenda mendatang untuk semester ini.</p>
    @endforelse
    <div class="if-entry">
        <a class="if-btn if-soft" href="{{ $principal ? route('jadwal-supervisi.index', ['semester' => $period['semester'], 'tahun_ajaran' => $period['ajaran']]) : route('guru.rekap.laporan', ['supel'] + $period) }}">
            {{ $principal ? 'Lihat semua jadwal' : 'Lihat rekap supervisi' }}
            @include('layouts.icon', ['icon' => 'right'])
        </a>
    </div>
</section>
