@extends('layouts.app')
@section('title','Rekap & Laporan')
@section('content')
<div class="space-y-5">
    @include('kepsek.rekap.tabs')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <a class="text-sm text-slate-500" href="{{ route(auth()->user()->role->value.'.rekap.laporan',['laporan'=>$tab]+$filters) }}">← Kembali ke rekap</a>
            <h2 class="mt-2 text-xl font-bold text-school-navy">{{ $title }}</h2>
            <p class="text-sm text-slate-600">{{ $period }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($tab==='supel' && !$result)
                <span class="text-sm text-slate-500">PDF tersedia setelah ketiga tahap selesai.</span>
                @unless($personal)
                    <a class="font-semibold text-school-navy underline" href="{{ route('kepsek.pelaksanaan-supel.show', $schedule) }}">Buka Pelaksanaan Supel</a>
                @endunless
            @else
            <a class="rounded-xl bg-school-navy px-4 py-2 text-sm font-semibold text-white" href="{{ route(auth()->user()->role->value.'.rekap.detail',['laporan'=>$tab,'id'=>$id,'format'=>'pdf']+$filters) }}">Unduh PDF</a>
                @if($tab==='supel')
                    <a target="_blank" rel="noopener" class="rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold" href="{{ route(auth()->user()->role->value.'.rekap.detail',['laporan'=>$tab,'id'=>$id,'format'=>'pdf','cetak'=>1]) }}">Cetak</a>
                @endif
            @endif
        </div>
    </div>
    @include('kepsek.rekap.isi-detail',['printing'=>false])
</div>
@endsection
