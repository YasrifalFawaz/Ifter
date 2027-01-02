@extends('layouts.app')
@section('title','Rekap & Laporan')
@section('content')
<div class="if-reports">
    @include('kepsek.rekap.tabs')
    <div class="if-panel if-pad if-row">
        <div>
            <a class="if-btn if-soft mb-4" href="{{ route(auth()->user()->role->value.'.rekap.laporan',['laporan'=>$tab]+$filters) }}">@include('layouts.icon', ['icon' => 'back']) Kembali ke rekap</a>
            <h2>{{ $title }}</h2>
            <p>{{ $period }}</p>
        </div>
        <div class="if-actions">
            @if($tab==='supel' && !$result)
                <span class="if-state">PDF tersedia setelah ketiga tahap selesai.</span>
                @unless($personal)
                    <a class="if-btn if-soft" href="{{ route('kepsek.pelaksanaan-supel.show', $schedule) }}">Buka Pelaksanaan Supel</a>
                @endunless
            @else
            <a class="if-btn" href="{{ route(auth()->user()->role->value.'.rekap.detail',['laporan'=>$tab,'id'=>$id,'format'=>'pdf']+$filters) }}">@include('layouts.icon', ['icon' => 'download']) Unduh PDF</a>
                @if($tab==='supel')
                    <a target="_blank" rel="noopener" class="if-btn if-secondary" href="{{ route(auth()->user()->role->value.'.rekap.detail',['laporan'=>$tab,'id'=>$id,'format'=>'pdf','cetak'=>1]) }}">@include('layouts.icon', ['icon' => 'print']) Cetak</a>
                @endif
            @endif
        </div>
    </div>
    <section class="if-panel if-report-detail">
        @include('kepsek.rekap.isi-detail', ['printing' => false])
    </section>
</div>
@endsection
