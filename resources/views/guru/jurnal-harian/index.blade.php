@extends('layouts.app')

@section('title', 'Jurnal Harian Guru')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Form Tambah Jurnal Harian --}}
            <div class="lg:col-span-5">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <h2 class="text-base font-bold text-slate-900">Catat Jurnal Harian</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Tuliskan uraian kegiatan mengajar Anda pada tanggal pelaksanaan.
                    </p>

                    <form method="POST" action="{{ route('guru.jurnal-harian.store') }}" class="mt-5 space-y-4">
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

                        <div>
                            <label for="isi_kegiatan" class="block text-sm font-medium text-slate-700">Uraian Kegiatan</label>
                            <textarea
                                id="isi_kegiatan"
                                name="isi_kegiatan"
                                rows="4"
                                required
                                placeholder="Tuliskan kegiatan belajar mengajar atau aktivitas hari ini..."
                                class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                            >{{ old('isi_kegiatan') }}</textarea>
                            @error('isi_kegiatan')
                                <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button
                            type="submit"
                            class="inline-flex w-full items-center justify-center rounded-xl bg-school-navy px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-school-navy-light focus:outline-none focus:ring-4 focus:ring-school-navy/25 cursor-pointer"
                        >
                            Simpan Jurnal
                        </button>
                    </form>
                </div>
            </div>

            {{-- Daftar Jurnal Harian Pribadi --}}
            <div class="lg:col-span-7">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Riwayat Jurnal Harian</h2>
                            <p class="mt-0.5 text-sm text-slate-500">Daftar jurnal harian yang Anda catat.</p>
                        </div>
                        <span class="inline-flex rounded-full bg-school-navy/10 px-3 py-1 text-xs font-semibold text-school-navy">
                            {{ $entries->count() }} Jurnal
                        </span>
                    </div>

                    @if ($entries->isEmpty())
                        <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                            Belum ada jurnal harian yang tersimpan.
                        </div>
                    @else
                        <div class="mt-5 space-y-4">
                            @foreach ($entries as $entry)
                                <article class="rounded-xl border border-slate-200 p-4">
                                    <div class="flex items-start justify-between gap-3">
                                        <p class="text-xs font-semibold uppercase tracking-wider text-school-navy">
                                            {{ $entry->tanggal->format('d/m/Y') }}
                                        </p>

                                        <form method="POST" action="{{ route('guru.jurnal-harian.destroy', $entry) }}">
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

                                    <p class="mt-2 text-sm leading-relaxed text-slate-700">{{ $entry->isi_kegiatan }}</p>

                                    <details class="mt-3">
                                        <summary class="cursor-pointer text-xs font-medium text-slate-500 hover:text-school-navy">
                                            Edit Jurnal
                                        </summary>
                                        <form method="POST" action="{{ route('guru.jurnal-harian.update', $entry) }}" class="mt-3 space-y-3 border-t border-slate-100 pt-3">
                                            @csrf
                                            @method('PUT')

                                            <div>
                                                <label for="edit-tanggal-{{ $entry->id }}" class="block text-xs font-medium text-slate-600">Tanggal</label>
                                                <input
                                                    id="edit-tanggal-{{ $entry->id }}"
                                                    name="tanggal"
                                                    type="date"
                                                    value="{{ $entry->tanggal->toDateString() }}"
                                                    required
                                                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-900"
                                                >
                                            </div>

                                            <div>
                                                <label for="edit-kegiatan-{{ $entry->id }}" class="block text-xs font-medium text-slate-600">Uraian Kegiatan</label>
                                                <textarea
                                                    id="edit-kegiatan-{{ $entry->id }}"
                                                    name="isi_kegiatan"
                                                    rows="2"
                                                    required
                                                    class="mt-1 block w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm text-slate-900"
                                                >{{ $entry->isi_kegiatan }}</textarea>
                                            </div>

                                            <button
                                                type="submit"
                                                class="rounded-lg bg-school-navy px-3 py-1.5 text-xs font-semibold text-white hover:bg-school-navy-light cursor-pointer"
                                            >
                                                Simpan Perubahan
                                            </button>
                                        </form>
                                    </details>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
