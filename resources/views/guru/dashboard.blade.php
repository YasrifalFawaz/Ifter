@extends('layouts.app')

@section('title', 'Dashboard Guru')

@section('content')
    <div class="space-y-6">
        {{-- Ringkasan Status PRD 4.3 --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Jadwal Supervisi Pribadi</p>
                <p class="mt-2 text-2xl font-bold text-school-navy">Belum Dijadwalkan</p>
                <p class="mt-1 text-xs text-slate-500">Supervisi semesteran</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Kelengkapan Bahan Ajar</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">0 Berkas</p>
                <p class="mt-1 text-xs text-slate-500">Terhubung ke Dokumen Guru</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Rekap Kehadiran Bulan Ini</p>
                <p class="mt-2 text-2xl font-bold text-school-crimson">{{ $currentAttendance ? ($currentAttendance->persentase_kehadiran !== null ? $currentAttendance->persentase_kehadiran.'%' : 'Terkirim') : 'Belum diunggah' }}</p>
                <p class="mt-1 text-xs text-slate-500"><a href="{{ route('guru.presensi.index') }}" class="underline">{{ $currentAttendance ? 'Lihat presensi' : 'Unggah PDF bulan ini' }}</a></p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-medium text-slate-500">Penugasan Tambahan Aktif</p>
                <p class="mt-2 text-2xl font-bold text-slate-900">0 Tugas</p>
                <p class="mt-1 text-xs text-slate-500">Penunjukan Kepala Sekolah</p>
            </div>
        </div>

        {{-- Daftar Fitur Sidebar --}}
        <div>
            <h2 class="text-base font-bold text-slate-900">Fitur Guru</h2>
            <p class="mt-0.5 text-sm text-slate-500">Pilih menu di bawah atau melalui sidebar untuk mengakses fitur guru.</p>

            <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($modules as $slug => $item)
                    @php
                        $moduleUrl = match ($slug) {
                            'jurnal-harian' => route('guru.jurnal-harian.index'),
                            'bahan-ajar' => route('guru.bahan-ajar.index'),
                            'penugasan-tambahan' => route('guru.penugasan-tambahan.index'),
                            'presensi' => route('guru.presensi.index'),
                            'anekdot' => route('guru.anekdot.index'),
                            'rekap-laporan' => route('guru.rekap.index'),
                            default => route('guru.module', $slug),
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
