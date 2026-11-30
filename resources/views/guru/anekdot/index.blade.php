@extends('layouts.app')

@section('title', 'Catatan Anekdot')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Form Tambah Catatan Anekdot --}}
            <div class="lg:col-span-5">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <h2 class="text-base font-bold text-slate-900">Tambah Catatan Anekdot</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Catat kejadian khusus atau insidental siswa secara privat.
                    </p>

                    <form method="POST" action="{{ route('guru.anekdot.store') }}" class="mt-5 space-y-4">
                        @csrf

                        <div>
                            <label for="tanggal" class="block text-sm font-medium text-slate-700">Tanggal</label>
                            <input
                                id="tanggal"
                                name="tanggal"
                                type="date"
                                value="{{ old('tanggal', now()->toDateString()) }}"
                                required
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                            >
                            @error('tanggal')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="nama_siswa" class="block text-sm font-medium text-slate-700">Nama Siswa</label>
                                <input
                                    id="nama_siswa"
                                    name="nama_siswa"
                                    type="text"
                                    value="{{ old('nama_siswa') }}"
                                    required
                                    placeholder="Nama lengkap siswa"
                                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                                >
                                @error('nama_siswa')
                                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="kelas" class="block text-sm font-medium text-slate-700">Kelas</label>
                                <input
                                    id="kelas"
                                    name="kelas"
                                    type="text"
                                    value="{{ old('kelas') }}"
                                    required
                                    placeholder="Misal: 5A"
                                    class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                                >
                                @error('kelas')
                                    <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div>
                            <label for="uraian_kejadian" class="block text-sm font-medium text-slate-700">Uraian Kejadian</label>
                            <textarea
                                id="uraian_kejadian"
                                name="uraian_kejadian"
                                rows="3"
                                required
                                placeholder="Jelaskan kejadian khusus atau perkembangan siswa..."
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                            >{{ old('uraian_kejadian') }}</textarea>
                            @error('uraian_kejadian')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tindak_lanjut" class="block text-sm font-medium text-slate-700">Tindak Lanjut</label>
                            <textarea
                                id="tindak_lanjut"
                                name="tindak_lanjut"
                                rows="2"
                                required
                                placeholder="Langkah pembinaan atau tindak lanjut yang dilakukan..."
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                            >{{ old('tindak_lanjut') }}</textarea>
                            @error('tindak_lanjut')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center rounded-xl bg-school-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-school-navy-light focus:outline-none focus:ring-4 focus:ring-school-navy/25 cursor-pointer"
                        >
                            Simpan Catatan
                        </button>
                    </form>
                </div>
            </div>

            {{-- Daftar Catatan Anekdot Pribadi --}}
            <div class="lg:col-span-7">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Riwayat Catatan Anekdot</h2>
                            <p class="mt-0.5 text-sm text-slate-500">Hanya dapat diakses oleh Anda (privat).</p>
                        </div>
                        <span class="inline-flex rounded-full bg-school-navy/10 px-3 py-1 text-xs font-semibold text-school-navy">
                            {{ $records->count() }} Catatan
                        </span>
                    </div>

                    @if ($records->isEmpty())
                        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                            Belum ada catatan anekdot yang tersimpan.
                        </div>
                    @else
                        <div class="mt-5 space-y-4">
                            @foreach ($records as $record)
                                <article class="rounded-xl border border-slate-200 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="text-sm font-bold text-slate-900">{{ $record->nama_siswa }}</h3>
                                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">
                                                    Kelas {{ $record->kelas }}
                                                </span>
                                            </div>
                                            <p class="mt-0.5 text-xs text-slate-500">
                                                {{ $record->tanggal->format('d/m/Y') }}
                                            </p>
                                        </div>

                                        <form method="POST" action="{{ route('guru.anekdot.destroy', $record) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="rounded-lg px-2.5 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-50 cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </div>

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
        </div>
    </div>
@endsection
