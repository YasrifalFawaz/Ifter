@extends('layouts.app')
@section('title','Unduh Arsip ZIP')
@section('content')
<form method="post" action="{{ route('kepsek.arsip.zip') }}" class="if-panel if-pad if-zip">
    @csrf
    @foreach(request()->only('tahun_ajaran','semester','kategori','versi') as $field=>$value)
        <input type="hidden" name="{{ $field }}" value="{{ $value }}">
    @endforeach
    <h2>{{ \App\Models\Arsip::CATEGORIES[$category]??'Semua kategori' }} · {{ $scope['tahun_ajaran'] }}</h2>
    @foreach($labels as $name=>$state)<p>Semester {{ $name }} · {{ $state }}</p>@endforeach
    <p>{{ $versions->count() }} dokumen beserta daftar isi Excel. Pembuatan laporan aktif dapat memerlukan waktu.</p>
    @foreach($warnings as $warning)<p class="if-warning">{{ $warning }}</p>@endforeach
    @if($warnings && $versions->count())
        <label class="if-consent"><input required type="checkbox" name="tersedia" value="1"> Unduh hanya dokumen yang tersedia.</label>
    @endif
    <div class="if-actions">
        <a class="if-btn if-secondary" href="{{ $term?route('kepsek.arsip.semester',request()->only('tahun_ajaran','semester','kategori','versi')):route('kepsek.arsip.index') }}">Kembali</a>
        @if($versions->count())<button class="if-btn">@include('layouts.icon', ['icon' => 'download']) Unduh ZIP</button>@endif
    </div>
</form>
@endsection
