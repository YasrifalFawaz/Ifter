@extends('layouts.app')

@section('title', 'Instrumen Pelaksanaan Supel')

@section('content')
    @php
        $detailPerencanaan = $penilaian?->detail_perencanaan ?? [];
        $detailProses = $penilaian?->detail_proses ?? [];
        $detailPenilaian = $penilaian?->detail_penilaian ?? [];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('kepsek.pelaksanaan-supel.index') }}" class="text-xs font-semibold text-school-navy hover:underline">
                    &larr; Kembali ke Daftar Pelaksanaan Supel
                </a>
                <h2 class="mt-1 text-lg font-bold text-slate-900">
                    Supervisi: {{ $jadwal->guru->name }}
                </h2>
                <p class="text-xs text-slate-500">
                    Kelas {{ $jadwal->kelas }} &bull; {{ $jadwal->tanggal_supervisi->format('d/m/Y H:i') }} &bull; Semester {{ $jadwal->semester }} ({{ $jadwal->tahun_ajaran }})
                </p>
            </div>
        </div>

        @if (session('status'))
            <div role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        {{-- Live Score Summary --}}
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold text-slate-500">1. Perencanaan Pembelajaran (SM = 64)</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-school-navy" data-score-display="perencanaan">
                        {{ number_format((float) ($penilaian?->nilai_perencanaan ?? 0), 2) }}
                    </span>
                    <span class="rounded-full bg-school-navy/10 px-2.5 py-0.5 text-xs font-semibold text-school-navy" data-grade-display="perencanaan">
                        {{ \App\Support\SupelInstruments::predicate((float) ($penilaian?->nilai_perencanaan ?? 0))['grade'] }}
                        ({{ \App\Support\SupelInstruments::predicate((float) ($penilaian?->nilai_perencanaan ?? 0))['label'] }})
                    </span>
                </div>
                <p class="mt-1 text-xs text-slate-500">Skor Perolehan (SP): <span data-sp-display="perencanaan">{{ $penilaian?->skor_perencanaan ?? 0 }}</span> / 64</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold text-slate-500">2. Proses Pembelajaran (SM = 192)</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-school-navy" data-score-display="proses">
                        {{ number_format((float) ($penilaian?->nilai_proses ?? 0), 2) }}
                    </span>
                    <span class="rounded-full bg-school-navy/10 px-2.5 py-0.5 text-xs font-semibold text-school-navy" data-grade-display="proses">
                        {{ \App\Support\SupelInstruments::predicate((float) ($penilaian?->nilai_proses ?? 0))['grade'] }}
                        ({{ \App\Support\SupelInstruments::predicate((float) ($penilaian?->nilai_proses ?? 0))['label'] }})
                    </span>
                </div>
                <p class="mt-1 text-xs text-slate-500">Skor Perolehan (SP): <span data-sp-display="proses">{{ $penilaian?->skor_proses ?? 0 }}</span> / 192</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
                <p class="text-xs font-semibold text-slate-500">3. Penilaian Hasil Belajar (SM = 40)</p>
                <div class="mt-2 flex items-baseline justify-between">
                    <span class="text-2xl font-bold text-school-navy" data-score-display="penilaian">
                        {{ number_format((float) ($penilaian?->nilai_penilaian ?? 0), 2) }}
                    </span>
                    <span class="rounded-full bg-school-navy/10 px-2.5 py-0.5 text-xs font-semibold text-school-navy" data-grade-display="penilaian">
                        {{ \App\Support\SupelInstruments::predicate((float) ($penilaian?->nilai_penilaian ?? 0))['grade'] }}
                        ({{ \App\Support\SupelInstruments::predicate((float) ($penilaian?->nilai_penilaian ?? 0))['label'] }})
                    </span>
                </div>
                <p class="mt-1 text-xs text-slate-500">Skor Perolehan (SP): <span data-sp-display="penilaian">{{ $penilaian?->skor_penilaian ?? 0 }}</span> / 40</p>
            </div>
        </div>

        <form method="POST" action="{{ route('kepsek.pelaksanaan-supel.save', $jadwal) }}" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- Metadata Tambahan --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="mapel" class="block text-xs font-semibold text-slate-700">Mata Pelajaran</label>
                        <input
                            id="mapel"
                            name="mapel"
                            type="text"
                            value="{{ old('mapel', $penilaian?->mapel) }}"
                            placeholder="Misal: Matematika"
                            class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                        >
                    </div>
                    <div>
                        <label for="nilai_kehadiran" class="block text-xs font-semibold text-slate-700">Nilai Kehadiran (0-100)</label>
                        <input
                            id="nilai_kehadiran"
                            name="nilai_kehadiran"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            value="{{ old('nilai_kehadiran', $penilaian?->nilai_kehadiran ?? 0) }}"
                            class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                        >
                    </div>
                    <div>
                        <label for="nilai_tambahan" class="block text-xs font-semibold text-slate-700">Nilai Penugasan Tambahan (0-100)</label>
                        <input
                            id="nilai_tambahan"
                            name="nilai_tambahan"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            value="{{ old('nilai_tambahan', $penilaian?->nilai_tambahan ?? 0) }}"
                            class="mt-1 block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                        >
                    </div>
                </div>
            </div>

            {{-- Tab Selector --}}
            <div class="flex flex-wrap gap-2">
                <button type="button" data-supel-tab="perencanaan" class="rounded-xl bg-school-navy px-4 py-2 text-sm font-semibold text-white cursor-pointer">
                    1. Perencanaan Pembelajaran (16)
                </button>
                <button type="button" data-supel-tab="proses" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    2. Proses Pembelajaran (48)
                </button>
                <button type="button" data-supel-tab="penilaian" class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                    3. Penilaian Hasil Belajar (10)
                </button>
            </div>

            {{-- Panel 1: Perencanaan Pembelajaran --}}
            <section data-supel-panel="perencanaan" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs space-y-5">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Instrumen Supervisi Perencanaan Pembelajaran</h3>
                    <p class="text-xs text-slate-500">Rumus: Nilai Akhir = (SP / 64) &times; 100. A: 86–100 (Sangat Baik), B: 70–85 (Baik), C: 55–69 (Cukup), D: &lt; 55 (Kurang).</p>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-600">
                            <tr>
                                <th class="px-3 py-3 w-12">No</th>
                                <th class="px-3 py-3">Aspek Pembinaan</th>
                                <th class="px-3 py-3 w-64">Kondisi (4 / 3 / 2 / 1 / 0)</th>
                                <th class="px-3 py-3 w-64">Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($perencanaanItems as $no => $label)
                                @php($val = (int) old("perencanaan_scores.{$no}", $detailPerencanaan['scores'][$no] ?? 0))
                                <tr>
                                    <td class="px-3 py-2.5 text-xs font-semibold text-slate-600">{{ $no }}</td>
                                    <td class="px-3 py-2.5 text-sm text-slate-800">{{ $label }}</td>
                                    <td class="px-3 py-2.5">
                                        <select
                                            name="perencanaan_scores[{{ $no }}]"
                                            data-score-group="perencanaan"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                        >
                                            @foreach ($kondisiDokumenOptions as $score => $optLabel)
                                                <option value="{{ $score }}" @selected($val === $score)>{{ $score }} - {{ $optLabel }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <input
                                            type="text"
                                            name="perencanaan_deskripsi[{{ $no }}]"
                                            value="{{ old("perencanaan_deskripsi.{$no}", $detailPerencanaan['deskripsi'][$no] ?? '') }}"
                                            placeholder="Deskripsi opsional..."
                                            class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-800"
                                        >
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="perencanaan_catatan" class="block text-xs font-semibold text-slate-700">Catatan Perencanaan</label>
                        <textarea id="perencanaan_catatan" name="perencanaan_catatan" rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('perencanaan_catatan', $detailPerencanaan['catatan'] ?? '') }}</textarea>
                    </div>
                    <div>
                        <label for="perencanaan_tindak_lanjut" class="block text-xs font-semibold text-slate-700">Tindak Lanjut Perencanaan</label>
                        <textarea id="perencanaan_tindak_lanjut" name="perencanaan_tindak_lanjut" rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('perencanaan_tindak_lanjut', $detailPerencanaan['tindak_lanjut'] ?? '') }}</textarea>
                    </div>
                </div>
            </section>

            {{-- Panel 2: Proses Pembelajaran --}}
            <section data-supel-panel="proses" class="hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs space-y-5">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Instrumen Supervisi Observasi Proses Pembelajaran</h3>
                    <p class="text-xs text-slate-500">Rumus: Nilai Akhir = (SP / 192) &times; 100. Terdiri dari Kegiatan Pendahuluan (1–8), Kegiatan Inti (9–42), dan Kegiatan Penutup (43–48).</p>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-600">
                            <tr>
                                <th class="px-3 py-3 w-12">No</th>
                                <th class="px-3 py-3">Aspek Supervisi</th>
                                <th class="px-3 py-3 w-64">Kondisi (4 / 3 / 2 / 1 / 0)</th>
                                <th class="px-3 py-3 w-56">Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @php($lastSection = null)
                            @foreach ($prosesGroups as $group)
                                @if ($lastSection !== $group['section'])
                                    <tr class="bg-school-navy/5">
                                        <td colspan="4" class="px-3 py-2 text-xs font-bold uppercase tracking-wider text-school-navy">
                                            {{ $group['section'] }}
                                        </td>
                                    </tr>
                                    @php($lastSection = $group['section'])
                                @endif

                                @if ($group['subsection'])
                                    <tr class="bg-slate-50">
                                        <td colspan="4" class="px-3 py-2 text-xs font-semibold text-slate-700">
                                            {{ $group['subsection'] }}
                                        </td>
                                    </tr>
                                @endif

                                @foreach ($group['items'] as $no => $label)
                                    @php($val = (int) old("proses_scores.{$no}", $detailProses['scores'][$no] ?? 0))
                                    <tr>
                                        <td class="px-3 py-2.5 text-xs font-semibold text-slate-600">{{ $no }}</td>
                                        <td class="px-3 py-2.5 text-sm text-slate-800">{{ $label }}</td>
                                        <td class="px-3 py-2.5">
                                            <select
                                                name="proses_scores[{{ $no }}]"
                                                data-score-group="proses"
                                                class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                            >
                                                @foreach ($kondisiProsesOptions as $score => $optLabel)
                                                    <option value="{{ $score }}" @selected($val === $score)>{{ $score }} - {{ $optLabel }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <input
                                                type="text"
                                                name="proses_deskripsi[{{ $no }}]"
                                                value="{{ old("proses_deskripsi.{$no}", $detailProses['deskripsi'][$no] ?? '') }}"
                                                placeholder="Deskripsi opsional..."
                                                class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-800"
                                            >
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="proses_catatan" class="block text-xs font-semibold text-slate-700">Masukkan Pelaksanaan Proses Pembelajaran</label>
                        <textarea id="proses_catatan" name="proses_catatan" rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('proses_catatan', $detailProses['catatan'] ?? '') }}</textarea>
                    </div>
                    <div>
                        <label for="proses_tindak_lanjut" class="block text-xs font-semibold text-slate-700">Tindak Lanjut Proses Pembelajaran</label>
                        <textarea id="proses_tindak_lanjut" name="proses_tindak_lanjut" rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('proses_tindak_lanjut', $detailProses['tindak_lanjut'] ?? '') }}</textarea>
                    </div>
                </div>
            </section>

            {{-- Panel 3: Penilaian Hasil Belajar Peserta Didik --}}
            <section data-supel-panel="penilaian" class="hidden rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs space-y-5">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Instrumen Supervisi Penilaian Hasil Belajar Peserta Didik</h3>
                    <p class="text-xs text-slate-500">Rumus: Nilai Akhir = (SP / 40) &times; 100. A: 86–100 (Sangat Baik), B: 70–85 (Baik), C: 55–69 (Cukup), D: &lt; 55 (Kurang).</p>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-600">
                            <tr>
                                <th class="px-3 py-3 w-12">No</th>
                                <th class="px-3 py-3">Aspek Pembinaan</th>
                                <th class="px-3 py-3 w-64">Kondisi (4 / 3 / 2 / 1 / 0)</th>
                                <th class="px-3 py-3 w-64">Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($penilaianItems as $no => $label)
                                @php($val = (int) old("penilaian_scores.{$no}", $detailPenilaian['scores'][$no] ?? 0))
                                <tr>
                                    <td class="px-3 py-2.5 text-xs font-semibold text-slate-600">{{ $no }}</td>
                                    <td class="px-3 py-2.5 text-sm text-slate-800">{{ $label }}</td>
                                    <td class="px-3 py-2.5">
                                        <select
                                            name="penilaian_scores[{{ $no }}]"
                                            data-score-group="penilaian"
                                            class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                                        >
                                            @foreach ($kondisiDokumenOptions as $score => $optLabel)
                                                <option value="{{ $score }}" @selected($val === $score)>{{ $score }} - {{ $optLabel }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-2.5">
                                        <input
                                            type="text"
                                            name="penilaian_deskripsi[{{ $no }}]"
                                            value="{{ old("penilaian_deskripsi.{$no}", $detailPenilaian['deskripsi'][$no] ?? '') }}"
                                            placeholder="Deskripsi opsional..."
                                            class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-800"
                                        >
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="penilaian_catatan" class="block text-xs font-semibold text-slate-700">Catatan Penilaian</label>
                        <textarea id="penilaian_catatan" name="penilaian_catatan" rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('penilaian_catatan', $detailPenilaian['catatan'] ?? '') }}</textarea>
                    </div>
                    <div>
                        <label for="penilaian_tindak_lanjut" class="block text-xs font-semibold text-slate-700">Tindak Lanjut Penilaian</label>
                        <textarea id="penilaian_tindak_lanjut" name="penilaian_tindak_lanjut" rows="2" class="mt-1 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('penilaian_tindak_lanjut', $detailPenilaian['tindak_lanjut'] ?? '') }}</textarea>
                    </div>
                </div>
            </section>

            {{-- Catatan Umum Kepsek & Simpan --}}
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-2xs space-y-4">
                <div>
                    <label for="catatan_kepsek" class="block text-xs font-semibold text-slate-700">Catatan Umum Kepala Sekolah (Terenkripsi)</label>
                    <textarea
                        id="catatan_kepsek"
                        name="catatan_kepsek"
                        rows="2"
                        placeholder="Ringkasan evaluasi keseluruhan supervisi guru..."
                        class="mt-1 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm text-slate-900 focus:border-school-navy focus:outline-none focus:ring-4 focus:ring-school-navy/15"
                    >{{ old('catatan_kepsek', $penilaian?->catatan_kepsek) }}</textarea>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        class="inline-flex items-center justify-center rounded-xl bg-school-navy px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-school-navy-light cursor-pointer"
                    >
                        Simpan Hasil Pelaksanaan Supel
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const tabs = document.querySelectorAll('[data-supel-tab]');
            const panels = document.querySelectorAll('[data-supel-panel]');
            const maxScores = { perencanaan: 64, proses: 192, penilaian: 40 };

            tabs.forEach((tab) => {
                tab.addEventListener('click', () => {
                    const target = tab.dataset.supelTab;

                    tabs.forEach((btn) => {
                        const active = btn.dataset.supelTab === target;
                        btn.classList.toggle('bg-school-navy', active);
                        btn.classList.toggle('text-white', active);
                        btn.classList.toggle('border', !active);
                        btn.classList.toggle('border-slate-300', !active);
                        btn.classList.toggle('bg-white', !active);
                        btn.classList.toggle('text-slate-700', !active);
                    });

                    panels.forEach((panel) => {
                        panel.classList.toggle('hidden', panel.dataset.supelPanel !== target);
                    });
                });
            });

            const getPredicate = (nilai) => {
                if (nilai >= 86) return 'A (Sangat Baik)';
                if (nilai >= 70) return 'B (Baik)';
                if (nilai >= 55) return 'C (Cukup)';
                return 'D (Kurang)';
            };

            const recalcGroup = (group) => {
                const selects = document.querySelectorAll(`[data-score-group="${group}"]`);
                let sp = 0;
                selects.forEach((sel) => {
                    sp += parseInt(sel.value || '0', 10);
                });
                const sm = maxScores[group];
                const nilai = sm > 0 ? (sp / sm) * 100 : 0;

                const spEl = document.querySelector(`[data-sp-display="${group}"]`);
                const scoreEl = document.querySelector(`[data-score-display="${group}"]`);
                const gradeEl = document.querySelector(`[data-grade-display="${group}"]`);

                if (spEl) spEl.textContent = String(sp);
                if (scoreEl) scoreEl.textContent = nilai.toFixed(2);
                if (gradeEl) gradeEl.textContent = getPredicate(nilai);
            };

            document.querySelectorAll('[data-score-group]').forEach((select) => {
                select.addEventListener('change', () => recalcGroup(select.dataset.scoreGroup));
            });
        })();
    </script>
@endsection
