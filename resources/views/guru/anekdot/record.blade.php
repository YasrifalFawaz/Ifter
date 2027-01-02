<article class="if-record">
    <div class="if-row">
        <h3>{{ $record->nama_siswa }} · Kelas {{ $record->kelas }}</h3>
        <time datetime="{{ $record->tanggal->toDateString() }}">{{ $record->tanggal->locale('id')->isoFormat('D MMMM YYYY') }}</time>
    </div>
    @if($showTeacher ?? false)
        <small>{{ $record->guru->name }} · {{ $record->guru->email }}</small>
    @endif
    <p class="whitespace-pre-wrap"><strong>Kejadian</strong> · {{ $record->uraian_kejadian }}</p>
    <p class="whitespace-pre-wrap"><strong>Tindak lanjut</strong> · {{ $record->tindak_lanjut }}</p>
</article>
