@extends('layouts.app')
@section('title', 'Jadwal Supervisi')
@section('subtitle', 'Jadwalkan perencanaan, proses, dan penilaian pada tiga tanggal berbeda.')
@section('action')
    <button class="if-btn" type="button" data-open-dialog="jadwal-baru">
        @include('layouts.icon', ['icon' => 'plus']) Tambah Jadwal
    </button>
@endsection
@section('content')
    @include('layouts.feedback')
    <section class="if-panel">
        <div class="if-pad">
            <div class="if-row">
                <h2>Jadwal Supervisi Kelas</h2>
                <div class="if-totals">
                    <span>Semua <strong>{{ $stats['total'] }}</strong></span>
                    <span>Belum selesai <strong>{{ $stats['belum_dinilai'] }}</strong></span>
                    <span>Sudah dinilai <strong>{{ $stats['sudah_dinilai'] }}</strong></span>
                </div>
            </div>
            @include('kepsek.partials.teacher-filter', ['url' => route('jadwal-supervisi.index')])
        </div>
        @include('kepsek.partials.schedules', ['planning' => true])
    </section>
    @php
        $teacherOptions = ['' => 'Pilih guru'];
        foreach ($teachers as $teacher) {
            $teacherOptions[$teacher->id] = $teacher->name.' · '.$teacher->email;
        }
    @endphp
    @include('kepsek.jadwal-supervisi.form', ['schedule' => null])
    @foreach($schedules as $schedule)
        @include('kepsek.jadwal-supervisi.form')
    @endforeach
    @include('layouts.delete-dialog')
@endsection
