@extends('layouts.app')
@section('title', 'Pelaksanaan Supel')
@section('subtitle', 'Pilih guru atau tahap untuk mengisi instrumen supervisi dan penilaian.')
@section('action')
    <a class="if-btn if-soft" href="{{ route('jadwal-supervisi.index') }}">
        @include('layouts.icon', ['icon' => 'calendar']) Jadwal Supervisi
    </a>
@endsection
@section('content')
    <section class="if-panel">
        <div class="if-pad">
            <h2>Progres supervisi · {{ $schedules->total() }} jadwal</h2>
            @include('kepsek.partials.teacher-filter', ['url' => route('kepsek.pelaksanaan-supel.index')])
        </div>
        @include('kepsek.partials.schedules', ['planning' => false])
    </section>
@endsection
