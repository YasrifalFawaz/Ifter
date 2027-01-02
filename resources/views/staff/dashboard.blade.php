@extends('layouts.app')
@section('title', 'Beranda Staf')
@section('subtitle', 'Ringkasan penugasan Anda')
@section('action')
    <a class="if-btn" href="{{ route('staff.penugasan.index') }}">@include('layouts.icon', ['icon' => 'tasks']) Lihat Penugasan</a>
@endsection
@section('content')
    <div class="if-panel if-metrics">
        @foreach(['belum_unggah' => 'Belum unggah bukti', 'menunggu_feedback' => 'Menunggu umpan balik', 'selesai_feedback' => 'Sudah ada umpan balik'] as $key => $label)
            @include('layouts.metric', [
                'icon' => 'tasks', 'label' => $label, 'url' => route('staff.penugasan.index'),
                'value' => $stats[$key], 'description' => 'Dari '.$stats['total'].' penugasan',
            ])
        @endforeach
    </div>
    <section class="if-panel">
        <div class="if-pad"><h2>Progres unggah bukti</h2></div>
        @forelse($byType as $type)
            <article class="if-entry">
                <div class="flex-1">
                    <div class="if-row">
                        <h3>{{ $type->jenis }}</h3>
                        <strong>{{ round(100 * $type->uploaded / $type->total, 1) }}%</strong>
                    </div>
                    <div class="if-track" aria-hidden="true"><span style="width: {{ 100 * $type->uploaded / $type->total }}%"></span></div>
                    <p>{{ $type->uploaded }} dari {{ $type->total }} tugas sudah memiliki bukti.</p>
                    <small>{{ $type->reviewed }} tugas sudah mendapat umpan balik.</small>
                </div>
            </article>
        @empty
            <p class="if-entry">Belum ada penugasan dari kepala sekolah.</p>
        @endforelse
    </section>
@endsection
