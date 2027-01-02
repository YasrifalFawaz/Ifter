@extends('layouts.app')
@section('title', 'Catatan Anekdot Siswa')
@section('subtitle', 'Hanya guru pembuat catatan dan kepala sekolah yang dapat membaca catatan ini.')
@section('content')
    <section class="if-panel">
        <div class="if-pad">
            <h2>Riwayat kejadian · {{ $records->count() }} catatan</h2>
            @include('kepsek.partials.teacher-filter', ['url' => route('kepsek.anekdot.index')])
        </div>
        @forelse($records as $record)
            @include('guru.anekdot.record', ['showTeacher' => true])
        @empty
            <p class="if-record">{{ $selectedGuruId ? 'Belum ada catatan dari guru yang dipilih.' : 'Belum ada catatan anekdot.' }}</p>
        @endforelse
    </section>
@endsection
