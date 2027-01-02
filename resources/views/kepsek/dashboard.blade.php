@extends('layouts.app')
@section('title', 'Beranda Kepala Sekolah')
@section('subtitle', 'Semester '.$period['semester'].' · Tahun ajaran '.$period['ajaran'])
@section('content')
    @php
        $journalUrl = route('kepsek.rekap.laporan', ['jurnal', 'tanggal' => $date->toDateString()]);
    @endphp
    <div class="if-panel if-metrics">
        @include('layouts.metric', [
            'icon' => 'users', 'label' => 'Presensi '.$attendance['period'],
            'url' => route('kepsek.rekap.index'), 'value' => $attendance['uploaded'],
            'total' => $attendance['total'], 'unit' => 'pegawai',
            'description' => $attendance['progress'].'% sudah mengunggah PDF',
        ])
        @include('layouts.metric', [
            'icon' => 'book', 'label' => 'Jurnal harian', 'url' => $journalUrl,
            'value' => $journalStats['Guru yang mencatat'], 'total' => $journalStats['Total guru'], 'unit' => 'guru',
            'description' => $journalStats['Jumlah jurnal'].' jurnal dari '.$journalStats['Guru yang mencatat'].' guru '.($date->isToday() ? 'hari ini' : $date->format('d/m/Y')),
        ])
        @include('layouts.metric', [
            'icon' => 'calendar', 'label' => 'Supervisi selesai',
            'url' => route('kepsek.rekap.laporan', ['supel'] + $period),
            'value' => $supervision['Selesai'], 'total' => $supervision['Total guru'], 'unit' => 'guru',
            'description' => 'Guru yang menuntaskan seluruh tahap',
        ])
    </div>
    <div class="if-grid">
        @include('layouts.journals', ['principal' => true])
        @include('layouts.agenda', ['principal' => true])
    </div>
@endsection
