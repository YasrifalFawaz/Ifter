@extends('layouts.app')

@section('title', 'Penugasan Tambahan')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ session('error') }}
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Daftar Penugasan Tambahan</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Penugasan tambahan dari Kepala Sekolah (seperti pembimbingan lomba) beserta unggah bukti pelaksanaan.
                    </p>
                </div>
                <span class="inline-flex rounded-full bg-school-navy/10 px-3 py-1 text-xs font-semibold text-school-navy">
                    {{ $assignments->count() }} Penugasan
                </span>
            </div>

            @if ($assignments->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                    Belum ada penugasan tambahan yang diberikan oleh Kepala Sekolah.
                </div>
            @else
                <div class="mt-5 space-y-4">
                    @foreach ($assignments as $assignment)
                        @include('penugasan.assignment', ['routePrefix' => 'guru.penugasan-tambahan'])
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
