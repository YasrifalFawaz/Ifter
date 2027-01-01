@extends('layouts.app')

@section('title', 'Dokumen Guru')

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-900">Dokumen Guru</h2>
                <p class="mt-0.5 text-sm text-slate-500">Perangkat pembelajaran dan bahan ajar untuk supervisi guru.</p>
            </div>
            <form action="{{ route('kepsek.dokumen-guru.index') }}" method="GET" class="flex items-center gap-2">
                <select name="guru_id" aria-label="Filter berdasarkan guru" class="min-w-0 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:ring-school-navy/15">
                    <option value="">Semua Guru</option>
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected($selectedGuruId === $teacher->id)>{{ $teacher->name }}</option>
                    @endforeach
                </select>
                <button class="rounded-xl bg-school-navy px-4 py-2 text-sm font-semibold text-white hover:bg-school-navy-light">Filter</button>
            </form>
        </div>
        @if (session('document_error'))
            <p role="alert" class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800">{{ session('document_error') }}</p>
        @endif
        <div class="mt-5 space-y-4">
            @forelse ($records as $record)
                <article class="rounded-xl border border-slate-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="break-words text-sm font-bold text-slate-900">{{ $record->judul }}</h3>
                            <p class="mt-1 text-sm text-slate-600">{{ $record->guru->name }} · Semester {{ $record->semester }} · {{ $record->tahun_ajaran }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route('kepsek.dokumen-guru.download', $record) }}" class="rounded-xl bg-school-navy/10 px-3 py-2 text-sm font-semibold text-school-navy hover:bg-school-navy/15">Akses berkas</a>
                        </div>
                    </div>
                    @if ($record->catatan_supel)
                        <p class="mt-3 text-xs font-semibold text-slate-600">Catatan supervisi</p>
                        <p class="mt-1 whitespace-pre-line break-words text-sm text-slate-700">{{ $record->catatan_supel }}</p>
                    @endif
                </article>
            @empty
                <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                    {{ $selectedGuruId ? 'Tidak ada dokumen untuk guru yang dipilih.' : 'Belum ada bahan ajar yang diunggah.' }}
                </p>
            @endforelse
            {{ $records->links() }}
        </div>
    </div>
@endsection
