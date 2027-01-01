@if($tab==='jurnal')
    <h2 class="font-bold text-school-navy">{{ $teacher->name }} · {{ $entries->count() }} jurnal</h2>
    @forelse($entries as $entry)
        <article class="rounded-2xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-school-navy">{{ $entry->tanggal->format('d/m/Y') }}</h3>
            <p class="mt-2 whitespace-pre-wrap break-words text-sm leading-6" style="white-space:pre-wrap">{{ $entry->isi_kegiatan }}</p>
        </article>
    @empty
        <p>Tidak ada jurnal pada periode ini.</p>
    @endforelse
@else
@php
    $fields = $tab==='penugasan' ? [
        'Penerima'=>$task->penerima->name,
        'Role'=>$task->penerima->role->label(),
        'Pemberi tugas'=>$task->pemberi?->name,
        'Jenis'=>$task->jenis,
        'Tanggal pemberian'=>$task->created_at->format('d/m/Y'),
        'Status'=>$status,
        'Deskripsi penugasan'=>$task->deskripsi,
        'Bukti pelaksanaan'=>$task->bukti_url?'Sudah diunggah':'Belum diunggah',
        'Feedback Kepala Sekolah'=>$task->feedback_kepsek,
    ] : [
        'Nama guru'=>$schedule->guru->name,
        'Kelas'=>$schedule->kelas,
        'Status'=>$status,
    ];
@endphp
<dl class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 text-sm sm:grid-cols-3">
    @foreach($fields as $label=>$value)
        <div class="{{ $loop->index>=6?'sm:col-span-3':'' }}">
            <dt class="text-xs text-slate-500">{{ $label }}</dt>
            <dd class="mt-1 whitespace-pre-line break-words font-medium text-school-navy">{{ $value ?? '—' }}</dd>
        </div>
    @endforeach
    @if(!$printing && $tab==='penugasan' && $task->bukti_url)
        <a class="font-semibold text-school-crimson" href="{{ route(($personal ?? false) ? 'guru.penugasan-tambahan.download-bukti' : 'penugasan.bukti',$task) }}" target="_blank" rel="noopener">Lihat bukti ↗</a>
    @endif
</dl>
@if($tab==='supel')
    <div class="grid gap-3 sm:grid-cols-3">
        @foreach($sections as $section)
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-sm text-slate-500">{{ $section['label'] }}</p>
                <p class="text-xs text-slate-500">{{ $section['date']==='—' ? 'Tanggal belum tersedia' : 'Pelaksanaan '.$section['date'] }}</p>
                <strong class="text-xl text-school-navy">{{ $section['display'] }}</strong>
                @if($section['predicate'])
                    <span class="text-sm">{{ $section['predicate']['label'] }}</span>
                @endif
            </div>
        @endforeach
    </div>
    @foreach($sections as $section)
        @continue($section['value'] === null)
        @if($printing)
            <h2 style="break-before:page">{{ $section['label'] }}</h2>
        @else
            <details class="rounded-2xl border border-slate-200 bg-white p-4" @if($loop->first) open @endif>
                <summary class="cursor-pointer font-semibold text-school-navy">{{ $section['label'] }}</summary>
        @endif
        <p class="my-3 text-sm">Tanggal {{ $section['date'] }} · Total skor {{ $section['score'] ?? '—' }} / {{ $section['maximum'] }} · Nilai {{ $section['display'] }} · {{ $section['predicate']['label'] }}</p>
        <div class="overflow-x-auto">
            <table class="instrument w-full min-w-[560px] text-left text-sm">
                <thead class="bg-slate-50"><tr>
                    @foreach(['No.','Indikator','Skor','Deskripsi'] as $label)<th class="p-3">{{ $label }}</th>@endforeach
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($section['items'] as $number=>$item)
                        <tr>
                            <td class="p-3">{{ $number }}</td>
                            <td class="p-3">{{ $item }}</td>
                            <td class="p-3 font-semibold">{{ $section['detail']['scores'][$number] ?? '—' }}</td>
                            <td class="max-w-xs break-words p-3">{{ $section['detail']['deskripsi'][$number] ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <dl class="mt-4 space-y-2 text-sm">
            @foreach(['catatan'=>'Catatan','tindak_lanjut'=>'Tindak lanjut'] as $key=>$label)
                <div><dt class="font-semibold">{{ $label }}</dt><dd class="whitespace-pre-line break-words">{{ $section['detail'][$key] ?? '—' }}</dd></div>
            @endforeach
        </dl>
        @unless($printing)</details>@endunless
    @endforeach
    @if($result)
    <section class="rounded-xl border border-slate-200 bg-white p-5">
        <h3 class="font-semibold text-school-navy">Catatan Kepala Sekolah</h3>
        <p class="mt-2 whitespace-pre-line break-words text-sm">{{ $result->catatan_kepsek ?? '—' }}</p>
    </section>
    @endif
@endif
@endif
