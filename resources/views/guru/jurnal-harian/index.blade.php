@extends('layouts.app')
@section('title', 'Jurnal Harian')
@section('subtitle', auth()->user()->name.' · Guru')
@section('content')
    @include('layouts.feedback')
    <div class="if-grid if-records">
        <form class="if-panel if-pad if-form" method="POST" action="{{ route('guru.jurnal-harian.store') }}" data-save>
            @csrf
            <h2>Catat kegiatan</h2>
            @include('layouts.control', ['control' => ['name' => 'tanggal', 'type' => 'date', 'label' => 'Tanggal kegiatan', 'value' => today()->toDateString()]])
            @include('layouts.control', ['control' => ['name' => 'isi_kegiatan', 'type' => 'textarea', 'label' => 'Uraian kegiatan', 'rows' => 6]])
            <div class="if-actions">
                <button class="if-btn" type="submit">@include('layouts.icon', ['icon' => 'save']) Simpan Jurnal</button>
            </div>
        </form>
        <section class="if-panel">
            <div class="if-row if-pad"><h2>Riwayat jurnal</h2><span>{{ $entries->count() }} entri</span></div>
            <div class="if-history">
                @forelse($entries as $entry)
                    <article class="if-entry">
                        <span class="if-avatar">@include('layouts.icon', ['icon' => 'book'])</span>
                        <div class="min-w-0">
                            <strong>{{ $entry->tanggal->locale('id')->isoFormat('D MMMM YYYY') }}</strong>
                            <p class="whitespace-pre-wrap">{{ $entry->isi_kegiatan }}</p>
                        </div>
                    </article>
                @empty
                    <p class="if-entry">Belum ada jurnal. Isi tanggal dan uraian kegiatan untuk membuat entri pertama.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
