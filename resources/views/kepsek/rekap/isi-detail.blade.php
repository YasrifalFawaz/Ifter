@if($tab==='jurnal')
    <h2 class="if-pad">{{ $teacher->name }} · {{ $entries->count() }} jurnal</h2>
    @forelse($entries as $entry)
        <article class="if-record">
            <h3>{{ $entry->tanggal->format('d/m/Y') }}</h3>
            <p style="white-space:pre-wrap">{{ $entry->isi_kegiatan }}</p>
        </article>
    @empty
        <p>Tidak ada jurnal pada periode ini.</p>
    @endforelse
@else
@php
    $fields = $tab==='penugasan' ? [
        'Penerima'=>$task->penerima->name,
        'Peran'=>$task->penerima->role->label(),
        'Pemberi tugas'=>$task->pemberi?->name,
        'Jenis'=>$task->jenis,
        'Tanggal pemberian'=>$task->created_at->format('d/m/Y'),
        'Status'=>$status,
        'Deskripsi penugasan'=>$task->deskripsi,
        'Bukti pelaksanaan'=>$task->bukti_url?'Sudah diunggah':'Belum diunggah',
        'Umpan balik kepala sekolah'=>$task->feedback_kepsek,
    ] : [
        'Nama guru'=>$schedule->guru->name,
        'Kelas'=>$schedule->kelas,
        'Status'=>$status,
    ];
@endphp
<dl class="if-facts">
    @foreach($fields as $label=>$value)
        <div>
            <dt>{{ $label }}</dt>
            <dd>{{ $value ?? '—' }}</dd>
        </div>
    @endforeach
</dl>
    @if(!$printing && $tab==='penugasan' && $task->bukti_url)
        @include('penugasan.proof', [
            'assignment' => $task,
            'proofUrl' => route(($personal ?? false) ? 'guru.penugasan-tambahan.download-bukti' : 'penugasan.bukti', $task),
            'principalView' => true,
        ])
    @endif
@if($tab==='supel')
    <div class="if-figures if-grades">
        @foreach($sections as $section)
            <div>
                <p>{{ $section['label'] }}</p>
                <p class="if-caption">{{ $section['date']==='—' ? 'Tanggal belum tersedia' : 'Pelaksanaan '.$section['date'] }}</p>
                <strong>{{ $section['display'] }}</strong>
                @if($section['predicate'])
                    <span>{{ $section['predicate']['label'] }}</span>
                @endif
            </div>
        @endforeach
    </div>
    @foreach($sections as $section)
        @continue($section['value'] === null)
        @if($printing)
            <h2 style="break-before:page">{{ $section['label'] }}</h2>
        @else
            <details class="if-fold" @if($loop->first) open @endif>
                <summary>{{ $section['label'] }}</summary>
        @endif
        <p class="if-caption">Tanggal {{ $section['date'] }} · Total skor {{ $section['score'] ?? '—' }} / {{ $section['maximum'] }} · Nilai {{ $section['display'] }} · {{ $section['predicate']['label'] }}</p>
        <div class="if-sheet" @unless($printing) role="region" aria-label="{{ $section['label'] }}" tabindex="0" @endunless>
            <table class="if-data instrument">
                <thead><tr>
                    @foreach(['No.','Indikator','Skor','Deskripsi'] as $label)<th scope="col">{{ $label }}</th>@endforeach
                </tr></thead>
                <tbody>
                    @foreach($section['items'] as $number=>$item)
                        <tr>
                            <td>{{ $number }}</td>
                            <td>{{ $item }}</td>
                            <td>{{ $section['detail']['scores'][$number] ?? '—' }}</td>
                            <td>{{ $section['detail']['deskripsi'][$number] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <dl class="if-facts">
            @foreach(['catatan'=>'Catatan','tindak_lanjut'=>'Tindak lanjut'] as $key=>$label)
                <div><dt>{{ $label }}</dt><dd>{{ $section['detail'][$key] ?? '—' }}</dd></div>
            @endforeach
        </dl>
        @unless($printing)</details>@endunless
    @endforeach
    @if($result)
    <section class="if-record">
        <h3>Catatan Kepala Sekolah</h3>
        <p>{{ $result->catatan_kepsek ?? '—' }}</p>
    </section>
    @endif
@endif
@endif
