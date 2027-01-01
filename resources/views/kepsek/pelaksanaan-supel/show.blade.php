@extends('layouts.app')

@section('title', 'Instrumen Pelaksanaan Supel')

@section('content')
    @php
        $stage = $stages[$active];
        $detail = $stage->detail;
        $completed = $stages->where('selesai', true)->count();
        $titles = [
            'perencanaan' => 'Instrumen Supervisi Perencanaan Pembelajaran',
            'proses' => 'Instrumen Supervisi Observasi Proses Pembelajaran',
            'penilaian' => 'Instrumen Supervisi Penilaian Hasil Belajar Peserta Didik',
        ];
        $count = \App\Support\SupelInstruments::COUNTS[$active];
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
                    Kelas {{ $jadwal->kelas }} &bull; Semester {{ $jadwal->semester }} ({{ $jadwal->tahun_ajaran }})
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

        <div>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-sm">
                <h2 class="font-bold text-school-navy">{{ $penilaian ? 'Selesai' : ($jadwal->tahapan->isEmpty() ? 'Belum dimulai' : 'Dalam proses') }}</h2>
                <span class="text-slate-600">{{ $completed }}/3 tahap selesai</span>
            </div>
            <nav aria-label="Tahapan supervisi" class="grid gap-3 md:grid-cols-3">
                @foreach ($stages as $key => $item)
                    <a href="{{ route('kepsek.pelaksanaan-supel.show', [$jadwal, 'tahap' => $key]) }}"
                        @if ($active === $key) aria-current="page" @endif
                        class="rounded-2xl border p-4 {{ $active === $key ? 'border-school-navy bg-school-navy text-white' : 'border-slate-200 bg-white text-school-navy hover:border-school-navy' }}">
                        <div class="flex flex-wrap items-center justify-between gap-1">
                            <strong>{{ $loop->iteration }}. {{ ucfirst($key) }}</strong>
                            <span class="text-xs">{{ $item->status() }}</span>
                        </div>
                        <p class="mt-2 text-xs">{{ $jadwal->tanggalTahap($key)?->format('d/m/Y H:i') ?? 'Belum dijadwalkan' }}</p>
                        @if ($item->selesai)
                            @php($value = $penilaian?->{'nilai_'.$key} ?? $item->result()['nilai'])
                            <p class="mt-2 font-semibold">Nilai {{ number_format($value, 2) }} &middot; {{ \App\Support\SupelInstruments::predicate((float) $value)['label'] }}</p>
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>

        <form id="supel" method="POST" action="{{ route('kepsek.pelaksanaan-supel.save', $jadwal) }}" class="space-y-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="tahap" value="{{ $active }}">
            <section class="rounded-2xl border border-slate-200 bg-white p-5">
                <h2 class="font-bold text-school-navy">{{ $titles[$active] }}</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="text-sm font-medium">
                        Jadwal {{ ucfirst($active) }}
                        <p class="mt-1 font-semibold text-school-navy">{{ $jadwal->tanggalTahap($active)?->format('d/m/Y H:i') ?? 'Belum dijadwalkan' }}</p>
                        <a href="{{ route('jadwal-supervisi.index', ['guru_id' => $jadwal->guru_id]) }}" class="text-xs text-school-navy underline">Kelola di Jadwal Supervisi</a>
                    </div>
                    @if ($active !== 'perencanaan' && ($stages['perencanaan']->detail['mapel'] ?? $penilaian?->mapel))
                        <p class="text-sm">Mata Pelajaran: {{ $stages['perencanaan']->detail['mapel'] ?? $penilaian?->mapel }}</p>
                    @endif
                </div>
                <p class="mt-3 text-xs text-slate-500">Simpan perubahan sebelum berpindah tahap.</p>
            </section>

            @foreach ($groups as $section)
                @if (isset($section['section']))
                    <h3 class="rounded-xl bg-sky-50 px-4 py-3 text-sm font-bold text-school-navy">
                        {{ $section['section'] }} @if ($section['subsection']) &mdash; {{ $section['subsection'] }} @endif
                    </h3>
                @endif
                @foreach ($section['items'] as $no => $label)
                    @php($selected = old($active.'_scores.'.$no, $detail['scores'][$no] ?? null))
                    @include('kepsek.pelaksanaan-supel._question-card', [
                        'group' => $active,
                        'selectedScore' => $selected === null ? null : (int) $selected,
                        'deskripsiValue' => old($active.'_deskripsi.'.$no, $detail['deskripsi'][$no] ?? ''),
                    ])
                @endforeach
            @endforeach

            <div class="grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 sm:grid-cols-2">
                @foreach (['catatan' => 'Catatan', 'tindak_lanjut' => 'Tindak Lanjut'] as $field => $title)
                    <label class="text-sm font-semibold">{{ $title }} {{ ucfirst($active) }}
                        <textarea name="{{ $active }}_{{ $field }}" rows="3" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 font-normal">{{ old($active.'_'.$field, $detail[$field] ?? '') }}</textarea>
                    </label>
                @endforeach
                @if ($active === 'penilaian')
                    @foreach (['nilai_kehadiran' => 'Nilai Kehadiran', 'nilai_tambahan' => 'Nilai Penugasan Tambahan'] as $field => $title)
                        <label class="text-sm font-semibold">{{ $title }} (0?100)
                            <input type="number" min="0" max="100" step="0.01" name="{{ $field }}" value="{{ old($field, $detail[$field] ?? $penilaian?->{$field} ?? 0) }}" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 font-normal">
                        </label>
                    @endforeach
                    <label class="text-sm font-semibold sm:col-span-2">Catatan Umum Kepala Sekolah
                        <textarea name="catatan_kepsek" rows="3" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 font-normal">{{ old('catatan_kepsek', $detail['catatan_kepsek'] ?? $penilaian?->catatan_kepsek) }}</textarea>
                    </label>
                @endif
            </div>

            <div class="sticky bottom-0 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-lg">
                <output id="summary" class="text-sm font-semibold text-school-navy"></output>
                <div class="flex flex-wrap gap-2">
                    @if (! $stage->selesai)
                        <button type="submit" name="aksi" value="draf" formnovalidate class="cursor-pointer rounded-xl border border-school-navy px-4 py-2 text-sm font-semibold text-school-navy">Simpan Draf</button>
                    @endif
                    <button type="submit" name="aksi" value="selesai" class="cursor-pointer rounded-xl bg-school-navy px-4 py-2 text-sm font-semibold text-white">{{ $stage->selesai ? 'Simpan Perubahan' : 'Selesaikan Tahap' }}</button>
                </div>
            </div>
        </form>
    </div>
    <script>
        (() => {
            const form = document.getElementById('supel');
            const count = {{ $count }};
            const update = () => {
                const answers = [...form.querySelectorAll('input[type=radio]:checked')];
                const score = answers.reduce((sum, input) => sum + Number(input.value), 0);
                const value = answers.length === count ? ' ? Nilai ' + (score * 100 / (4 * count)).toFixed(2) : '';
                document.getElementById('summary').textContent = answers.length + '/' + count + ' terisi ? Skor ' + score + '/' + (4 * count) + value;
            };
            form.addEventListener('change', ({target}) => {
                if (target.type !== 'radio') return;
                target.closest('.grid').nextElementSibling.querySelector('[data-auto-note-text]').textContent =
                    'Skor ' + target.value + ': ' + target.dataset.scoreLabel;
                update();
            });
            const warn = event => {
                event.preventDefault();
                event.returnValue = true;
            };
            form.addEventListener('input', () => window.addEventListener('beforeunload', warn));
            form.addEventListener('submit', () => window.removeEventListener('beforeunload', warn));
            update();
        })();
    </script>
@endsection
