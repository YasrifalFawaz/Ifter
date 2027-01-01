@extends('layouts.app')

@section('title', 'Statistik Dashboard Staff Sekolah')

@section('content')
    @php
        $cards = [
            ['Total Penugasan', $stats['total'], 'text-school-navy'],
            ['Belum Unggah Bukti', $stats['belum_unggah'], 'text-school-crimson'],
            ['Menunggu Feedback', $stats['menunggu_feedback'], 'text-amber-700'],
            ['Sudah Ada Feedback', $stats['selesai_feedback'], 'text-emerald-700'],
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-lg font-bold text-slate-900">Statistik Penugasan</h2>
                <p class="text-sm text-slate-500">Semua tugas Anda dari Kepala Sekolah sejak awal penugasan.</p>
            </div>
            <a href="{{ route('staff.penugasan.index') }}" class="rounded-xl bg-school-navy px-4 py-2.5 text-sm font-semibold text-white hover:bg-school-navy-light">
                Lihat Penugasan &rarr;
            </a>
        </div>

        <dl class="grid grid-cols-2 gap-4 xl:grid-cols-4">
            @foreach ($cards as [$label, $count, $color])
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                    <dt class="text-sm font-medium text-slate-600">{{ $label }}</dt>
                    <dd class="mt-2 text-3xl font-bold {{ $color }}">{{ $count }}</dd>
                </div>
            @endforeach
        </dl>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <h2 class="text-base font-bold text-slate-900">Progres Unggah Bukti</h2>
            <p class="mt-1 text-sm text-slate-500">Persentase tugas yang sudah memiliki bukti untuk setiap jenis penugasan.</p>
            <div class="mt-6 space-y-6">
                @forelse ($byType as $type)
                    @php
                        $percentage = round(100 * $type->uploaded / $type->total, 1);
                    @endphp
                    <div>
                        <div class="flex items-center justify-between gap-3 text-sm font-semibold text-school-navy">
                            <h3>{{ $type->jenis }}</h3>
                            <span>{{ str_replace('.', ',', (string) $percentage) }}%</span>
                        </div>
                        <div class="mt-2 h-3 overflow-hidden rounded-full bg-slate-100" aria-hidden="true">
                            <div class="h-full rounded-full bg-school-navy" style="width: {{ $percentage }}%"></div>
                        </div>
                        <div class="mt-2 flex flex-wrap justify-between gap-2 text-xs text-slate-600">
                            <span>{{ $type->uploaded }} dari {{ $type->total }} tugas sudah memiliki bukti</span>
                            <span>{{ $type->reviewed }} tugas sudah mendapat feedback</span>
                        </div>
                    </div>
                @empty
                    <p class="rounded-xl bg-slate-50 p-6 text-center text-sm text-slate-500">Belum ada penugasan dari Kepala Sekolah.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
