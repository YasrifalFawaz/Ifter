<table class="if-table if-schedules">
    <caption class="sr-only">Jadwal dan status supervisi setiap guru</caption>
    <thead>
        <tr>
            <th scope="col">Guru dan kelas</th>
            @foreach(\App\Support\SupelInstruments::COUNTS as $key => $count)
                <th scope="col">{{ ucfirst($key) }}</th>
            @endforeach
            <th scope="col">Tindakan</th>
        </tr>
    </thead>
    <tbody>
        @forelse($schedules as $schedule)
            @php
                $result = $schedule->penilaian;
                $started = $schedule->tahapan->isNotEmpty();
                $completed = $result ? 3 : $schedule->tahapan->where('selesai', true)->count();
            @endphp
            <tr>
                <th scope="row">
                    {{ $schedule->guru->name }} · Kelas {{ $schedule->kelas }}
                    @if($planning)<small>{{ $schedule->guru->email }}</small>@endif
                    <small>{{ $result?->mapel ? $result->mapel.' · ' : '' }}{{ $schedule->semester }} · {{ $schedule->tahun_ajaran }}</small>
                    @if($planning)
                        <small>{{ $result ? 'Sudah dinilai' : ($started ? 'Dalam proses' : 'Terjadwal') }}</small>
                    @endif
                </th>
                @foreach(\App\Support\SupelInstruments::COUNTS as $key => $count)
                    <td data-label="{{ ucfirst($key) }}">
                        <div>
                            @unless($planning)
                                @php($stage = $schedule->tahap($key))
                                <a class="if-btn if-ghost" href="{{ route('kepsek.pelaksanaan-supel.show', [$schedule, 'tahap' => $key]) }}">
                                    <span class="sr-only">{{ ucfirst($key) }} {{ $schedule->guru->name }}</span>
                                    {{ $stage->status() }}
                                </a>
                                @if($stage->selesai)
                                    @php($value = $result?->{'nilai_'.$key} ?? $stage->result()['nilai'])
                                    <strong>{{ number_format($value, 2) }} ({{ \App\Support\SupelInstruments::predicate((float) $value)['grade'] }})</strong>
                                @endif
                            @endunless
                            <span>{{ $schedule->tanggalTahap($key)?->format('d/m/Y H:i') ?? 'Belum dijadwalkan' }}</span>
                        </div>
                    </td>
                @endforeach
                <td>
                    <div class="if-actions">
                        @if($planning)
                            <button class="if-btn if-soft" type="button" data-open-dialog="jadwal-{{ $schedule->id }}" aria-label="Ubah jadwal {{ $schedule->guru->name }}">
                                @include('layouts.icon', ['icon' => 'note']) Ubah
                            </button>
                            @if(!$result && !$started)
                                @include('layouts.delete', ['url' => route('jadwal-supervisi.destroy', $schedule), 'subject' => 'jadwal '.$schedule->guru->name.' kelas '.$schedule->kelas.' semester '.$schedule->semester.' '.$schedule->tahun_ajaran])
                            @endif
                        @else
                            <a class="if-btn if-soft" href="{{ route('kepsek.pelaksanaan-supel.show', $schedule) }}">
                                {{ $result ? 'Tinjau' : ($started ? 'Lanjutkan' : 'Mulai') }} ({{ $completed }}/3)
                                @include('layouts.icon', ['icon' => 'right'])
                            </a>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5">Belum ada jadwal supervisi untuk pilihan ini.</td></tr>
        @endforelse
    </tbody>
</table>
@if($schedules->hasPages())<div class="if-pad">{{ $schedules->links() }}</div>@endif
