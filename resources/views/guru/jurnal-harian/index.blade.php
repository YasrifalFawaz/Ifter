@extends('layouts.app')

@section('title', 'Jurnal Harian Guru')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        <div class="space-y-6">
            {{-- Form Tambah Jurnal Harian --}}
            <div>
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
            <div>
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
                                    <p class="text-xs font-semibold uppercase tracking-wider text-school-navy">
                                        {{ $entry->tanggal->format('d/m/Y') }}
                                    </p>

                                    <p class="mt-2 text-sm leading-relaxed text-slate-700">{{ $entry->isi_kegiatan }}</p>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
