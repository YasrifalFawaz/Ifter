@extends('layouts.app')

@section('title', 'Catatan Anekdot Guru')

@section('content')
    <div class="space-y-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Catatan Anekdot Siswa</h2>
                    <p class="mt-0.5 text-sm text-slate-500">
                        Hanya dapat diakses oleh guru pembuat catatan dan Kepala Sekolah.
                    </p>
                </div>

                <form method="GET" action="{{ route('kepsek.anekdot.index') }}" class="flex items-center gap-2">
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
                    <button
                        type="submit"
                        class="rounded-xl bg-school-navy px-4 py-2 text-sm font-semibold text-white transition hover:bg-school-navy-light cursor-pointer"
                    >
                        Filter
                    </button>
                </form>
            </div>

            @if ($records->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                    Belum ada catatan anekdot yang tercatat.
                </div>
            @else
                <div class="mt-5 space-y-4">
                    @foreach ($records as $record)
                        <article class="rounded-xl border border-slate-200 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-sm font-bold text-slate-900">{{ $record->nama_siswa }}</h3>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                        Kelas {{ $record->kelas }}
                                    </span>
                                </div>
                                <span class="text-xs text-slate-500">
                                    {{ $record->tanggal->format('d/m/Y') }}
                                </span>
                            </div>

                            <p class="mt-1 text-xs font-medium text-school-navy">
                                Guru: {{ $record->guru->name }} (NUPTK: {{ $record->guru->nuptk }})
                            </p>

                            <p class="mt-3 text-sm text-slate-700">
                                <span class="font-semibold text-slate-900">Kejadian:</span> {{ $record->uraian_kejadian }}
                            </p>
                            <p class="mt-1.5 text-sm text-slate-700">
                                <span class="font-semibold text-slate-900">Tindak Lanjut:</span> {{ $record->tindak_lanjut }}
                            </p>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
