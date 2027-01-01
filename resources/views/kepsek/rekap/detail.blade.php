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
            <a class="rounded-xl bg-school-navy px-4 py-2 text-sm font-semibold text-white" href="{{ route(auth()->user()->role->value.'.rekap.detail',['laporan'=>$tab,'id'=>$id,'format'=>'pdf']+$filters) }}">Unduh PDF</a>
        </div>
    </div>
    @include('kepsek.rekap.isi-detail',['printing'=>false])
</div>
@endsection
