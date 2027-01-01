@extends('layouts.app')

@section('title', 'Dashboard Kepala Sekolah')

@section('content')
    <div class="space-y-6">
        {{-- Ringkasan Status PRD 4.2 --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Rekap Kehadiran Bulanan</p>
                <a href="{{ route('kepsek.rekap.index') }}" class="mt-2 block text-xl font-bold text-school-navy">{{ $attendance['uploaded'] }} / {{ $attendance['total'] }} pegawai · {{ $attendance['progress'] }}%</a>
                <progress class="h-2 w-full accent-emerald-600" value="{{ $attendance['progress'] }}" max="100"></progress>
                <p class="mt-1 text-xs text-slate-500">{{ $attendance['period'] }} · {{ $attendance['total'] - $attendance['uploaded'] }} belum upload</p>
                <a href="{{ route('kepsek.rekap.index') }}" class="text-xs font-semibold text-school-crimson">Lihat rekap →</a>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Progres Bahan Ajar</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">0 Guru</p>
                <p class="mt-1 text-xs text-slate-500">Siap untuk supervisi</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Jadwal Supervisi Terdekat</p>
                <p class="mt-2 text-2xl font-bold text-school-navy">Belum Ada</p>
                <p class="mt-1 text-xs text-slate-500">Siklus 6 bulan sekali</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Laporan Staff Menunggu</p>
                <p class="mt-2 text-2xl font-bold text-school-crimson">0</p>
                <p class="mt-1 text-xs text-slate-500">Menunggu feedback Kepsek</p>
            </div>
        </div>

        <a href="{{ route('kepsek.rekap.laporan','jurnal') }}" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs hover:border-school-navy/40">
            <div>
                <h2 class="text-sm font-semibold text-school-navy">Jurnal Harian Guru</h2>
                <p class="mt-1 text-sm text-slate-600">{{ $journalStats['Jumlah jurnal'] }} jurnal dari {{ $journalStats['Guru yang mencatat'] }} guru hari ini</p>
            </div>
            <span class="text-sm font-semibold text-school-crimson">Lihat jurnal →</span>
        </a>

        {{-- Daftar Fitur Sidebar --}}
        <div>
            <h2 class="text-base font-bold text-slate-900">Fitur Kepala Sekolah</h2>
            <p class="mt-0.5 text-sm text-slate-500">Pilih menu di bawah atau melalui sidebar untuk mengelola sistem.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($modules as $slug => $item)
                    @php
                        $moduleUrl = match ($slug) {
                            'arsip' => route('kepsek.arsip.index'),
                            'rekap-laporan' => route('kepsek.rekap.index'),
                            'data-pegawai' => route('pegawai.index'),
                            'jadwal-supervisi' => route('jadwal-supervisi.index'),
                            'penugasan' => route('penugasan.index'),
                            'pelaksanaan-supel' => route('kepsek.pelaksanaan-supel.index'),
                            'dokumen-guru' => route('kepsek.dokumen-guru.index'),
                            'anekdot' => route('kepsek.anekdot.index'),
                            default => route('kepsek.module', $slug),
                        };
                    @endphp
                    <a
                        href="{{ $moduleUrl }}"
                        class="group flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs transition hover:border-school-navy/40 hover:shadow-sm"
                    >
                        <div>
                            <span class="inline-flex rounded-full bg-school-navy/10 px-2.5 py-0.5 text-[11px] font-semibold text-school-navy">
                                {{ $item['category'] }}
                            </span>
                            <h3 class="mt-3 text-base font-bold text-slate-900 group-hover:text-school-navy">
                                {{ $item['title'] }}
                            </h3>
                            <p class="mt-1.5 text-sm leading-relaxed text-slate-600">
                                {{ $item['description'] }}
                            </p>
                        </div>
                        <span class="mt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-school-crimson">
                            Buka Modul &rarr;
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@endsection
