@extends('layouts.app')

@section('title', $module['title'])

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-2xs">
        <span class="inline-flex rounded-full bg-school-navy/10 px-3 py-1 text-xs font-semibold text-school-navy">
            {{ $module['category'] }}
        </span>
        <h2 class="mt-3 text-xl font-bold text-slate-900">{{ $module['title'] }}</h2>
        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-slate-600">
            {{ $module['description'] }}
        </p>

        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-sm text-slate-500">
            Modul <strong>{{ $module['title'] }}</strong> siap dikembangkan pada tahap berikutnya sesuai alur Kepala Sekolah.
        </div>
    </div>
@endsection
