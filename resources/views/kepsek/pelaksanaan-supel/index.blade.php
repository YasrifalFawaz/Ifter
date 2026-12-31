@extends('layouts.app')

@section('title', 'Pelaksanaan Supel')

@section('content')
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Pelaksanaan Supervisi &amp; Penilaian Guru (Supel)</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Pilih jadwal supervisi untuk mengisi 3 instrumen penilaian: Perencanaan Pembelajaran, Proses Pembelajaran, dan Penilaian Hasil Belajar.
                    </p>
                </div>

                <form method="GET" action="{{ route('kepsek.pelaksanaan-supel.index') }}" class="flex flex-wrap items-center gap-2">
                    <select
                        name="guru_id"
                        aria-label="Filter berdasarkan guru"
                        class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                        <option value="">Semua Guru</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected($selectedGuruId === $teacher->id)>
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>

                    <select
                        name="semester"
                        aria-label="Filter berdasarkan semester"
                        class="rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                        <option value="">Semua Semester</option>
                        <option value="Ganjil" @selected($selectedSemester === 'Ganjil')>Ganjil</option>
                        <option value="Genap" @selected($selectedSemester === 'Genap')>Genap</option>
                    </select>

                    <button
                        type="submit"
                        class="rounded-xl bg-school-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-school-navy-light cursor-pointer"
                    >
                        Filter
                    </button>
                </form>
            </div>

            @if ($schedules->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                    Belum ada jadwal supervisi. Silakan tambahkan jadwal di menu
                    <a href="{{ route('jadwal-supervisi.index') }}" class="font-semibold text-school-navy underline">Jadwal Supervisi</a>.
                </div>
            @else
                <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-600">
                            <tr>
                                <th class="px-4 py-3">Guru &amp; Kelas</th>
                                <th class="px-4 py-3">Tanggal &amp; Semester</th>
                                <th class="px-4 py-3">Perencanaan</th>
                                <th class="px-4 py-3">Proses</th>
                                <th class="px-4 py-3">Penilaian</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @foreach ($schedules as $schedule)
                                @php($eval = $schedule->penilaian)
                                <tr class="hover:bg-slate-50/75">
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-slate-900">{{ $schedule->guru->name }}</p>
                                        <p class="text-xs text-slate-500">Kelas {{ $schedule->kelas }} {{ $eval?->mapel ? '• '.$eval->mapel : '' }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-600">
                                        <p>{{ $schedule->tanggal_supervisi->format('d/m/Y H:i') }}</p>
                                        <p>{{ $schedule->semester }} &mdash; {{ $schedule->tahun_ajaran }}</p>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs">
                                        @if ($eval)
                                            @php($pred = \App\Support\SupelInstruments::predicate((float) $eval->nilai_perencanaan))
                                            <span class="font-semibold text-slate-900">{{ number_format((float) $eval->nilai_perencanaan, 2) }}</span>
                                            <span class="ml-1 rounded-full bg-school-navy/10 px-2 py-0.5 text-[11px] font-semibold text-school-navy">{{ $pred['grade'] }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs">
                                        @if ($eval)
                                            @php($pred = \App\Support\SupelInstruments::predicate((float) $eval->nilai_proses))
                                            <span class="font-semibold text-slate-900">{{ number_format((float) $eval->nilai_proses, 2) }}</span>
                                            <span class="ml-1 rounded-full bg-school-navy/10 px-2 py-0.5 text-[11px] font-semibold text-school-navy">{{ $pred['grade'] }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-xs">
                                        @if ($eval)
                                            @php($pred = \App\Support\SupelInstruments::predicate((float) $eval->nilai_penilaian))
                                            <span class="font-semibold text-slate-900">{{ number_format((float) $eval->nilai_penilaian, 2) }}</span>
                                            <span class="ml-1 rounded-full bg-school-navy/10 px-2 py-0.5 text-[11px] font-semibold text-school-navy">{{ $pred['grade'] }}</span>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right">
                                        <a
                                            href="{{ route('kepsek.pelaksanaan-supel.show', $schedule) }}"
                                            class="inline-flex items-center rounded-xl bg-school-navy px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-school-navy-light"
                                        >
                                            {{ $eval ? 'Lihat / Edit Supel' : 'Isi Instrumen Supel' }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($schedules->hasPages())
                    <div class="mt-4">
                        {{ $schedules->links() }}
                    </div>
                @endif
            @endif
        </div>
    </div>
@endsection
