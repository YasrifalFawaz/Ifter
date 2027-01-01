@extends('layouts.app')
@section('title','Arsip Semester')
@section('content')
@php
    $categories=\App\Models\Arsip::CATEGORIES;
    $params=$scope+($final?['versi'=>$final->versi]:[]);
    $current=!$final||$final->is($history->first());
    $field='max-w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm';
@endphp
<div class="space-y-5">
    <nav aria-label="Navigasi arsip" class="flex flex-wrap items-center gap-2 text-sm text-slate-600">
        <a class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold text-school-navy hover:bg-slate-50" href="{{ route('kepsek.arsip.index') }}">
            <span aria-hidden="true">←</span> Kembali ke daftar arsip
        </a>
        <a href="{{ route('kepsek.arsip.semester',$params) }}">{{ $scope['tahun_ajaran'] }} · {{ $scope['semester'] }}</a>
        @if($category) / {{ $categories[$category] }} @endif
    </nav>
    @if(session('status'))<p role="status" class="rounded-xl bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="rounded-xl bg-red-50 p-4 text-red-800">{{ $errors->first() }}</p>@endif
    <section class="flex flex-wrap items-center justify-between gap-5 rounded-2xl bg-school-navy p-6 text-white">
        <div>
            <p class="text-sm text-slate-300">{{ $final?'Final · V'.$final->versi:'Aktif' }} · {{ $total }} dokumen</p>
            <h2 class="mt-1 text-xl font-bold">Semester {{ $scope['semester'] }} {{ $scope['tahun_ajaran'] }}</h2>
            @if($final)
                <p class="mt-2 text-sm">{{ $final->nama_pengarsip }} · {{ $final->created_at->format('d/m/Y H:i') }} · {{ \Illuminate\Support\Number::fileSize($final->total_ukuran) }}</p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2 text-sm font-semibold">
            @if($total)<a class="rounded-lg bg-white px-4 py-2 text-school-navy" href="{{ route('kepsek.arsip.zip',$params) }}">Unduh ZIP semester</a>@endif
            @if($current && (!$final || $changed))
                <a class="rounded-lg bg-school-crimson px-4 py-2" href="{{ route('kepsek.arsip.prepare',$scope) }}">{{ $final?'Lihat perubahan dan revisi':'Finalisasi semester' }}</a>
            @endif
        </div>
    </section>
    @if($changed)
        <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Data sumber berubah sejak finalisasi terakhir. Daftar ini tetap menampilkan salinan final.</p>
    @endif
    @foreach($warnings as $warning)<p class="rounded-xl bg-amber-50 p-3 text-sm text-amber-900">{{ $warning }}</p>@endforeach
    @if($final)
        <details class="rounded-xl border border-slate-200 bg-white p-4 text-sm">
            <summary class="cursor-pointer font-semibold text-school-navy">Riwayat finalisasi ({{ $history->count() }})</summary>
            @foreach($history as $entry)
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-3">
                    <div>
                        <a class="font-semibold text-school-navy underline" href="{{ route('kepsek.arsip.semester',$scope+['versi'=>$entry->versi]) }}">V{{ $entry->versi }} · {{ $entry->created_at->format('d/m/Y H:i') }}</a>
                        <p>{{ $entry->nama_pengarsip }} · {{ $entry->jumlah_dokumen }} dokumen</p>
                        <p class="break-words text-slate-600">{{ $entry->catatan }}</p>
                    </div>
                    <a class="font-semibold text-school-crimson" href="{{ route('kepsek.arsip.zip',$scope+['versi'=>$entry->versi]) }}">Unduh ZIP V{{ $entry->versi }}</a>
                </div>
            @endforeach
        </details>
    @endif
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        @foreach($categories as $key=>$label)
            <section class="rounded-xl border bg-white p-4 {{ $category===$key?'border-school-crimson':'border-slate-200' }}">
                <a class="block font-semibold text-school-navy" href="{{ route('kepsek.arsip.semester',$params+['kategori'=>$key]) }}#dokumen">{{ $label }} →</a>
                <div class="mt-3 flex justify-between gap-2 text-sm">
                    <span class="text-slate-500">{{ $groups->get($key,0) }} dokumen</span>
                    @if($groups->get($key))<a class="font-semibold text-school-crimson" href="{{ route('kepsek.arsip.zip',$params+['kategori'=>$key]) }}">Unduh ZIP</a>@endif
                </div>
            </section>
        @endforeach
    </div>
    <section id="dokumen" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-5">
        <h3 class="font-bold text-school-navy">{{ $categories[$category]??'Semua dokumen' }} ({{ $rows->total() }})</h3>
        @if($category === 'supel' && !$final)
            <p class="text-sm text-slate-600">Rekap PDF dan Excel mencakup semua status. PDF individual tersedia untuk setiap jadwal yang selesai 3/3.</p>
        @endif
        <form action="{{ route('kepsek.arsip.semester') }}#dokumen" class="flex flex-wrap items-center gap-2">
            @foreach($params as $key=>$value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <input type="search" class="{{ $field }} min-w-40 flex-1" name="cari" placeholder="Cari dokumen atau pegawai" value="{{ request('cari') }}">
            @foreach(['kategori'=>['Semua kategori',$categories],'bulan'=>['Semua bulan',\App\Support\PresensiPdf::MONTHS],'format'=>['Semua format',$formats->mapWithKeys(fn($format)=>[$format=>strtoupper($format)])]] as $key=>[$label,$options])
                <select name="{{ $key }}" aria-label="{{ $label }}" class="{{ $field }}">
                    <option value="">{{ $label }}</option>
                    @foreach($options as $value=>$option)<option value="{{ $value }}" @selected(request($key)==$value)>{{ $option }}</option>@endforeach
                </select>
            @endforeach
            <button class="rounded-lg bg-school-navy px-4 py-2 text-sm font-semibold text-white">Cari</button>
            <a class="p-2 text-sm" href="{{ route('kepsek.arsip.semester',$params) }}#dokumen">Reset</a>
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600"><tr>
                    @foreach(['Dokumen','Kategori','Pegawai','Format','Aksi'] as $label)<th class="p-3">{{ $label }}</th>@endforeach
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $doc)
                        @php($meta=$doc->metadata)
                        <tr>
                            <td class="min-w-48 break-words p-3">{{ $meta['nama_dokumen'] }}</td>
                            <td class="p-3">{{ $meta['sumber'] }}</td>
                            <td class="p-3">{{ $meta['nama_pegawai']??'—' }}</td>
                            <td class="p-3">{{ strtoupper($doc->format) }}</td>
                            <td class="space-x-2 whitespace-nowrap p-3 font-semibold text-school-crimson">
                                @foreach($doc->format==='pdf'?['lihat'=>'Lihat','unduh'=>'Unduh']:['unduh'=>'Unduh'] as $action=>$label)
                                    <a href="{{ $final?route('kepsek.arsip.file',[$doc,$action]):route('kepsek.arsip.active-file',['key'=>$doc->arsip_id,'action'=>$action,'kategori'=>$meta['kategori']]+$scope) }}" @if($action==='lihat') target="_blank" rel="noopener" @endif>{{ $label }}</a>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-5 text-center text-slate-500">Tidak ada dokumen untuk pilihan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $rows->fragment('dokumen')->links() }}
    </section>
</div>
@endsection
