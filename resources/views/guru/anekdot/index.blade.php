@extends('layouts.app')
@section('title', 'Catatan Anekdot')
@section('subtitle', 'Hanya Anda dan kepala sekolah yang dapat membaca catatan ini.')
@section('content')
    @include('layouts.feedback')
    <div class="if-grid if-records">
        <form class="if-panel if-pad if-form" method="POST" action="{{ route('guru.anekdot.store') }}" data-save>
            @csrf
            <h2>Tambah catatan</h2>
            @include('layouts.control', ['control' => ['name' => 'nama_siswa', 'label' => 'Nama siswa', 'max' => 255]])
            <div class="if-pair">
                @include('layouts.control', ['control' => ['name' => 'tanggal', 'type' => 'date', 'label' => 'Tanggal kejadian', 'value' => today()->toDateString()]])
                @include('layouts.control', ['control' => ['name' => 'kelas', 'label' => 'Kelas', 'max' => 32]])
            </div>
            @include('layouts.control', ['control' => ['name' => 'uraian_kejadian', 'type' => 'textarea', 'label' => 'Uraian kejadian']])
            @include('layouts.control', ['control' => ['name' => 'tindak_lanjut', 'type' => 'textarea', 'label' => 'Tindak lanjut']])
            <div class="if-actions">
                <button class="if-btn" type="submit">@include('layouts.icon', ['icon' => 'save']) Simpan Catatan</button>
            </div>
        </form>
        <section class="if-panel">
            <div class="if-row if-pad"><h2>Riwayat catatan</h2><span>{{ $records->count() }} catatan</span></div>
            <div class="if-history">
                @forelse($records as $record)
                    @include('guru.anekdot.record')
                @empty
                    <p class="if-entry">Belum ada catatan anekdot.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
