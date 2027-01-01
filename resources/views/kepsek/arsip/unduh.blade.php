@extends('layouts.app')
@section('title','Unduh Arsip ZIP')
@section('content')
<form method="post" action="{{ route('kepsek.arsip.zip') }}" class="mx-auto max-w-xl space-y-5 rounded-2xl border border-slate-200 bg-white p-6 text-sm">
    @csrf
    @foreach(request()->only('tahun_ajaran','semester','kategori','versi') as $field=>$value)
        <input type="hidden" name="{{ $field }}" value="{{ $value }}">
    @endforeach
    <h2 class="text-lg font-bold text-school-navy">{{ \App\Models\Arsip::CATEGORIES[$category]??'Semua kategori' }} · {{ $scope['tahun_ajaran'] }}</h2>
    @foreach($labels as $name=>$state)<p>Semester {{ $name }} · {{ $state }}</p>@endforeach
    <p>{{ $versions->count() }} dokumen beserta daftar isi Excel. Pembuatan laporan aktif dapat memerlukan waktu.</p>
    @foreach($warnings as $warning)<p class="text-amber-900">{{ $warning }}</p>@endforeach
    @if($warnings && $versions->count())
        <label class="block"><input required type="checkbox" name="tersedia" value="1"> Unduh hanya dokumen yang tersedia.</label>
    @endif
    <div class="flex justify-end gap-3">
        <a class="p-2" href="{{ $term?route('kepsek.arsip.semester',request()->only('tahun_ajaran','semester','kategori','versi')):route('kepsek.arsip.index') }}">Kembali</a>
        @if($versions->count())<button class="rounded-lg bg-school-navy px-4 py-2 font-semibold text-white">Unduh ZIP</button>@endif
    </div>
</form>
@endsection
