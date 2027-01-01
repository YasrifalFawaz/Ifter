@extends('layouts.app')
@section('title','Arsip Sekolah')
@section('content')
<div class="space-y-5">
    @if($errors->any())<p role="alert" class="rounded-xl bg-red-50 p-4 text-red-800">{{ $errors->first() }}</p>@endif
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-school-navy">Arsip per tahun ajaran</h2>
            <p class="mt-1 text-sm text-slate-600">Arsip aktif mengikuti data terbaru. Finalisasi menyimpan salinan tetap untuk audit.</p>
        </div>
    </div>
    <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-2xs">
        <table class="w-full text-left text-sm text-slate-700">
            <caption class="sr-only">Arsip per tahun ajaran dan semester</caption>
            <thead class="bg-slate-50 text-slate-600">
                <tr>
                    @foreach(['Tahun ajaran','Semester','Jumlah dokumen','Status','Aksi'] as $label)
                        <th scope="col" class="whitespace-nowrap p-3">{{ $label }}</th>
                    @endforeach
                </tr>
            </thead>
            @forelse($years as $year=>$cards)
                <tbody class="border-t border-slate-200">
                    @foreach($cards as $term=>$card)
                        <tr class="border-b border-slate-100 last:border-0 hover:bg-slate-50">
                            @if($loop->first)
                                <th rowspan="{{ count($cards) }}" scope="rowgroup" class="whitespace-nowrap border-r border-slate-100 p-3 text-school-navy">
                                    {{ $year }}
                                    @if(collect($cards)->sum('count'))
                                        <a class="mt-1 block text-xs font-semibold text-school-crimson hover:underline" href="{{ route('kepsek.arsip.zip',['tahun_ajaran'=>$year,'semester'=>'semua']) }}">Unduh ZIP tahun ajaran</a>
                                    @endif
                                </th>
                            @endif
                            <th scope="row" class="p-3 font-medium">{{ $term }}</th>
                            <td class="whitespace-nowrap p-3 tabular-nums">{{ $card['available']?$card['count'].' dokumen':'Belum ada dokumen' }}</td>
                            <td class="p-3">
                                @if($card['available'])
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ $card['final']?'bg-emerald-50 text-emerald-800':'bg-blue-50 text-blue-800' }}">{{ $card['final']?'Final · V'.$card['final']->versi:'Aktif' }}</span>
                                        @if($card['final'])
                                            @if($comparisons[$card['final']->id] === true)
                                                <a class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900 hover:underline" href="{{ route('kepsek.arsip.prepare',['tahun_ajaran'=>$year,'semester'=>$term]) }}">Ada perubahan →</a>
                                            @elseif($comparisons[$card['final']->id] === null)
                                                <span class="text-xs text-slate-600">Perubahan belum dapat diperiksa</span>
                                            @endif
                                        @endif
                                    </div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap p-3">
                                @if($card['available'])
                                    <a class="font-semibold text-school-navy hover:underline" href="{{ route('kepsek.arsip.semester',['tahun_ajaran'=>$year,'semester'=>$term]) }}">Buka semester →</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            @empty
                <tbody><tr><td colspan="5" class="p-6 text-center text-slate-500">Belum ada data sekolah. Semester akan muncul saat dokumen tersedia.</td></tr></tbody>
            @endforelse
        </table>
    </div>
</div>
@endsection
