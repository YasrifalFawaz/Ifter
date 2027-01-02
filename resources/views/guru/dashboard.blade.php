@extends('layouts.app')
@section('title', 'Beranda Guru')
@section('subtitle', 'Semester '.$period['semester'].' · Tahun ajaran '.$period['ajaran'])
@section('action')
    <div class="if-actions">
        <a class="if-btn" href="{{ route('guru.jurnal-harian.index') }}">@include('layouts.icon', ['icon' => 'book']) Isi Jurnal</a>
        <a class="if-btn if-soft" href="{{ route('guru.bahan-ajar.index') }}">@include('layouts.icon', ['icon' => 'folder']) Unggah Bahan Ajar</a>
    </div>
@endsection
@section('content')
    <div class="if-panel if-metrics">
        @include('layouts.metric', [
            'icon' => 'calendar', 'label' => 'Presensi '.now()->locale('id')->isoFormat('MMMM YYYY'),
            'url' => route('guru.presensi.index'),
            'value' => $currentAttendance ? ($currentAttendance->persentase_kehadiran !== null ? $currentAttendance->persentase_kehadiran.'%' : 'Terkirim') : 'Belum diunggah',
            'description' => $currentAttendance ? 'Lihat presensi' : 'Unggah PDF bulan ini',
        ])
        @include('layouts.metric', [
            'icon' => 'folder', 'label' => 'Bahan ajar', 'url' => route('guru.bahan-ajar.index'),
            'value' => $materials.' berkas', 'description' => 'Seluruh periode',
        ])
        @include('layouts.metric', [
            'icon' => 'tasks', 'label' => 'Penugasan tambahan', 'url' => route('guru.penugasan-tambahan.index'),
            'value' => $pending.' tugas', 'description' => 'Menunggu unggahan bukti',
        ])
    </div>
    <div class="if-grid">
        @include('layouts.journals', ['principal' => false])
        @include('layouts.agenda', ['principal' => false])
    </div>
@endsection
