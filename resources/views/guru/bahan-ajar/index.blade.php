@extends('layouts.app')

@section('title', 'Upload Bahan Ajar')

@section('content')
    <div class="space-y-6">
        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        {{-- Form Upload Bahan Ajar --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <h2 class="text-base font-bold text-slate-900">Upload Bahan Ajar</h2>
            <p class="mt-1 text-sm text-slate-500">
                Unggah perangkat pembelajaran (PDF, DOC/DOCX, PPT/PPTX, maks 5 MB). Dokumen otomatis terhubung ke menu Dokumen Guru Kepala Sekolah.
            </p>

            <form method="POST" action="{{ route('guru.bahan-ajar.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf

                <div>
                    <label for="judul" class="block text-sm font-medium text-slate-700">Judul Bahan Ajar</label>
                    <input
                        id="judul"
                        name="judul"
                        type="text"
                        value="{{ old('judul') }}"
                        required
                        placeholder="Misal: Modul Ajar Matematika Kelas 5 Semester Ganjil"
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >
                    @error('judul')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="semester" class="block text-sm font-medium text-slate-700">Semester</label>
                        <select
                            id="semester"
                            name="semester"
                            required
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                        >
                            <option value="Ganjil" @selected(old('semester', 'Ganjil') === 'Ganjil')>Ganjil</option>
                            <option value="Genap" @selected(old('semester') === 'Genap')>Genap</option>
                        </select>
                        @error('semester')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tahun_ajaran" class="block text-sm font-medium text-slate-700">Tahun Ajaran</label>
                        <input
                            id="tahun_ajaran"
                            name="tahun_ajaran"
                            type="text"
                            value="{{ old('tahun_ajaran', '2026/2027') }}"
                            required
                            placeholder="2026/2027"
                            class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                        >
                        @error('tahun_ajaran')
                            <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="file" class="block text-sm font-medium text-slate-700">File Bahan Ajar</label>
                    <input
                        id="file"
                        name="file"
                        type="file"
                        accept=".pdf,.doc,.docx,.ppt,.pptx"
                        required
                        class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-700 file:mr-4 file:rounded-lg file:border-0 file:bg-school-navy/10 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-school-navy hover:file:bg-school-navy/15"
                    >
                    @error('file')
                        <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <button
                    type="submit"
                    class="inline-flex w-full sm:w-auto items-center justify-center rounded-xl bg-school-navy px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-school-navy-light focus:outline-none focus:ring-4 focus:ring-school-navy/25 cursor-pointer"
                >
                    Unggah Bahan Ajar
                </button>
            </form>
        </div>

        {{-- Riwayat Bahan Ajar Pribadi --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Riwayat Bahan Ajar</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Daftar bahan ajar yang telah Anda unggah beserta catatan supervisi Kepala Sekolah.</p>
                </div>
                <span class="inline-flex rounded-full bg-school-navy/10 px-3 py-1 text-xs font-semibold text-school-navy">
                    {{ $materials->count() }} Berkas
                </span>
            </div>

            @if ($materials->isEmpty())
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">
                    Belum ada bahan ajar yang diunggah.
                </div>
            @else
                <div class="mt-5 space-y-4">
                    @foreach ($materials as $material)
                        <article class="rounded-xl border border-slate-200 p-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">{{ $material->judul }}</h3>
                                    <p class="mt-1 text-xs text-slate-500">
                                        Semester {{ $material->semester }} &bull; Tahun Ajaran {{ $material->tahun_ajaran }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <a
                                        href="{{ route('bahan-ajar.download', $material) }}"
                                        class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50"
                                    >
                                        Unduh
                                    </a>

                                    @if ($material->catatan_supel === null)
                                        <form method="POST" action="{{ route('guru.bahan-ajar.destroy', $material) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50 cursor-pointer"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>

                            @if ($material->catatan_supel)
                                <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5 text-xs text-emerald-900">
                                    <span class="font-semibold">Catatan Supel Kepsek:</span> {{ $material->catatan_supel }}
                                </div>
                            @else
                                <p class="mt-3 text-xs text-amber-700">
                                    Menunggu peninjauan supervisi (Supel) oleh Kepala Sekolah.
                                </p>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endsection
