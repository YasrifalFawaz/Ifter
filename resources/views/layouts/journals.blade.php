<section class="if-panel">
    <div class="if-row if-pad">
        <h2>{{ $principal ? 'Jurnal guru' : 'Jurnal terbaru' }}</h2>
        @if($principal)
            <form class="if-filter" action="{{ route('kepsek.dashboard') }}">
                <input aria-label="Tanggal jurnal" type="date" name="tanggal" required value="{{ $date->toDateString() }}">
                <button class="if-btn if-soft" type="submit">Lihat</button>
            </form>
        @endif
    </div>
    @if($principal && $errors->has('tanggal'))
        <p class="if-error" role="alert">{{ $errors->first('tanggal') }}</p>
    @endif
    @forelse($entries as $entry)
        <article class="if-entry">
            @if($principal)
                <span aria-hidden="true" class="if-avatar">{{ mb_strtoupper(mb_substr($entry->guru->name, 0, 2)) }}</span>
            @endif
            <div class="min-w-0">
                <strong>{{ $principal ? $entry->guru->name : $entry->tanggal->locale('id')->isoFormat('D MMMM YYYY') }}</strong>
                <p>{{ Illuminate\Support\Str::limit($entry->isi_kegiatan, 180) }}</p>
            </div>
        </article>
    @empty
        <p class="if-entry">{{ $principal ? 'Belum ada jurnal pada tanggal ini.' : 'Belum ada kegiatan yang dicatat.' }}</p>
    @endforelse
    <div class="if-entry">
        <a class="if-btn if-soft" href="{{ $principal ? $journalUrl : route('guru.jurnal-harian.index') }}">
            {{ $principal ? 'Lihat rekap jurnal' : 'Lihat riwayat jurnal' }} @include('layouts.icon', ['icon' => 'right'])
        </a>
    </div>
</section>
