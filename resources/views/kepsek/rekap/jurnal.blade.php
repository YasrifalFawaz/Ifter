@extends('layouts.app')
@section('title','Rekap & Laporan')
@section('content')
<div class="space-y-5">
    @include('kepsek.rekap.tabs')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-school-navy">{{ $title }}</h2>
            <p class="text-sm text-slate-500">{{ $period }}</p>
        </div>
        <nav class="flex gap-1 rounded-xl border border-slate-200 bg-white p-1 text-sm font-semibold">
            @foreach(['harian'=>'Harian','bulanan'=>'Bulanan'] as $key=>$label)
                <a class="rounded-lg px-4 py-2 {{ $monthly===($key==='bulanan')?'bg-school-navy text-white':'text-slate-600' }}" href="{{ route(auth()->user()->role->value.'.rekap.laporan',['laporan'=>$tab,'periode'=>$key,'nama'=>$filters['nama']??null]+($key==='bulanan'?['bulan'=>$date->month,'tahun'=>$date->year]:['tanggal'=>$date->isCurrentMonth()?today()->toDateString():$date->toDateString()])) }}">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
    @if($errors->any())
        <p class="rounded-xl bg-red-50 p-4 text-red-800" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="get" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-sm">
        <input type="hidden" name="periode" value="{{ $monthly?'bulanan':'harian' }}">
        @if($monthly)
            <label>Bulan
                <select name="bulan" class="mt-1 block rounded-lg border border-slate-200 p-2">
                    @foreach(\App\Support\PresensiPdf::MONTHS as $key=>$label)
                        <option value="{{ $key }}" @selected($date->month===$key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Tahun<input class="mt-1 block w-24 rounded-lg border border-slate-200 p-2" name="tahun" type="number" required min="2000" max="9998" value="{{ $date->year }}"></label>
        @else
            <label>Tanggal kegiatan<input class="mt-1 block rounded-lg border border-slate-200 p-2" type="date" name="tanggal" value="{{ $date->toDateString() }}" required></label>
        @endif
        @unless($personal)
            <label class="min-w-40 flex-1">Nama guru<input type="search" name="nama" maxlength="100" class="mt-1 block w-full rounded-lg border border-slate-200 p-2" placeholder="Cari guru" value="{{ $filters['nama']??'' }}"></label>
        @endunless
        <button class="rounded-lg bg-school-navy px-4 py-2 text-white">Terapkan</button>
        <a class="p-2 text-slate-600" href="{{ route(auth()->user()->role->value.'.rekap.laporan',['laporan'=>$tab,'periode'=>$monthly?'bulanan':'harian']) }}">Reset</a>
    </form>
    <dl class="grid sm:grid-cols-3 gap-3 rounded-2xl border border-slate-200 bg-white p-5">
        @foreach($stats as $label=>$value)
            <div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="mt-1 text-2xl font-bold text-school-navy">{{ $value }}</dd></div>
        @endforeach
    </dl>
    <section class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-bold text-school-navy">{{ $personal ? 'Kegiatan saya' : 'Daftar guru' }} ({{ $rows->total() }})</h3>
            @if($rows->total())
                <div class="flex flex-wrap gap-2">
                    @foreach(['pdf'=>'PDF','xlsx'=>'Excel'] as $format=>$label)
                        <a class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-school-navy hover:bg-slate-50" href="{{ route(auth()->user()->role->value.'.rekap.unduh',['laporan'=>$tab,'format'=>$format]+$filters) }}">Unduh {{ $label }}</a>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead class="bg-slate-50 text-slate-600"><tr>
                    @foreach($headers as $label)<th class="p-3">{{ $label }}</th>@endforeach
                    <th class="p-3">Aksi</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50">
                            @foreach($row['cells'] as $value)<td class="p-3 {{ $personal && $loop->last ? 'min-w-52 whitespace-normal break-words' : '' }}">{{ $personal && $loop->last ? \Illuminate\Support\Str::limit($value, 150) : $value }}</td>@endforeach
                            <td class="p-3">
                                @if($row['id'])
                                    <a class="font-semibold text-school-crimson" href="{{ route(auth()->user()->role->value.'.rekap.detail',['laporan'=>$tab,'id'=>$row['id']]+$filters) }}">Detail</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td class="p-6 text-center text-slate-500" colspan="{{ count($headers)+1 }}">{{ $personal ? 'Belum ada jurnal pada periode ini.' : 'Tidak ada guru yang sesuai dengan pencarian.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="my-3 text-xs text-slate-500">{{ $note }}</p>
        {{ $rows->links() }}
    </section>
</div>
@endsection
