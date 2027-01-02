@extends('layouts.app')
@section('title', 'Dokumen Guru')
@section('subtitle', 'Perangkat pembelajaran dan bahan ajar untuk supervisi guru.')
@section('content')
    @if(session('document_error'))
        <p class="if-error mb-4" role="alert">{{ session('document_error') }}</p>
    @endif
    <section class="if-panel">
        <div class="if-pad">
            <h2>Daftar dokumen · {{ $records->total() }}</h2>
            @include('kepsek.partials.teacher-filter', ['url' => route('kepsek.dokumen-guru.index')])
        </div>
        @forelse($records as $record)
            <article class="if-record">
                <div class="if-row">
                    <div>
                        <h3>{{ $record->judul }}</h3>
                        <small>{{ $record->guru->name }} · Semester {{ $record->semester }} · {{ $record->tahun_ajaran }}</small>
                    </div>
                    <div class="if-actions">
                        @include('guru.bahan-ajar.actions', ['material' => $record, 'downloadUrl' => route('kepsek.dokumen-guru.download', $record)])
                    </div>
                </div>
                @if($record->catatan_supel)
                    <p class="whitespace-pre-wrap"><strong>Catatan supervisi</strong> · {{ $record->catatan_supel }}</p>
                @endif
            </article>
        @empty
            <p class="if-record">{{ $selectedGuruId ? 'Tidak ada dokumen untuk guru yang dipilih.' : 'Belum ada bahan ajar yang diunggah.' }}</p>
        @endforelse
        @if($records->hasPages())<div class="if-pad">{{ $records->links() }}</div>@endif
    </section>
@endsection
