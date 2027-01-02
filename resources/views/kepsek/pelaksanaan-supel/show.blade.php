@extends('layouts.app')
@section('title', $jadwal->guru->name.' · Kelas '.$jadwal->kelas)
@section('subtitle', 'Supervisi '. $active.' · Semester '.$jadwal->semester.' · '.$jadwal->tahun_ajaran)
@section('back')
    <a href="{{ route('kepsek.pelaksanaan-supel.index') }}" class="if-btn if-soft mb-4">
        @include('layouts.icon', ['icon' => 'back']) Daftar supervisi
    </a>
@endsection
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
    @include('layouts.feedback')
    <form id="supel" class="if-instrument" method="POST" action="{{ route('kepsek.pelaksanaan-supel.save', $jadwal) }}" data-count="{{ $count }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="tahap" value="{{ $active }}">
        <section class="if-panel">
            <nav class="if-stages" aria-label="Tahapan supervisi">
                @foreach($stages as $key => $item)
                    <a href="{{ route('kepsek.pelaksanaan-supel.show', [$jadwal, 'tahap' => $key]) }}"
                        @if($active === $key) aria-current="page" @endif>
                        <strong>{{ $loop->iteration }}. {{ ucfirst($key) }}</strong>
                        <span>{{ $item->status() }}</span>
                        <small>{{ $jadwal->tanggalTahap($key)?->format('d/m/Y H:i') ?? 'Belum dijadwalkan' }}</small>
                        @if($item->selesai)
                            @php($value = $penilaian?->{'nilai_'.$key} ?? $item->result()['nilai'])
                            <small>Nilai {{ number_format($value, 2) }} · {{ \App\Support\SupelInstruments::predicate((float) $value)['label'] }}</small>
                        @endif
                    </a>
                @endforeach
            </nav>
            <div class="if-pad">
                <h2>{{ $titles[$active] }}</h2>
                @if($mapel = $stages['perencanaan']->detail['mapel'] ?? $penilaian?->mapel)
                    <p>Mata pelajaran · {{ $mapel }}</p>
                @endif
                <div class="if-row mt-3">
                    <span>{{ $completed }}/3 tahap selesai · Simpan sebelum berpindah tahap.</span>
                    <a class="if-btn if-soft" href="{{ route('jadwal-supervisi.index', ['guru_id' => $jadwal->guru_id]) }}">Kelola jadwal</a>
                </div>
                @unless($jadwal->tanggalTahap($active))
                    <p class="if-error">Lengkapi tanggal tahap ini di Jadwal Supervisi sebelum menyelesaikan penilaian.</p>
                @endunless
                <details class="if-rubric">
                    <summary>Panduan skor 0–4</summary>
                    @foreach($options as $score => $option)
                        <p><strong>{{ $score }}</strong> · {{ $option }}</p>
                    @endforeach
                </details>
            </div>
            @foreach ($groups as $section)
                @if (isset($section['section']))
                    <h3 class="if-record if-section">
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
            <div class="if-record">
                <h3>Catatan dan tindak lanjut</h3>
                <div class="if-pair">
                    @foreach(['catatan' => 'Catatan', 'tindak_lanjut' => 'Tindak lanjut'] as $field => $title)
                        <div class="if-field">
                            <label for="{{ $field }}">{{ $title }} {{ $active }}</label>
                            <textarea id="{{ $field }}" name="{{ $active }}_{{ $field }}" rows="3">{{ old($active.'_'.$field, $detail[$field] ?? '') }}</textarea>
                        </div>
                    @endforeach
                </div>
                @if($active === 'penilaian')
                    <div class="if-pair">
                        @foreach(['nilai_kehadiran' => 'Nilai kehadiran', 'nilai_tambahan' => 'Nilai penugasan tambahan'] as $field => $title)
                            <div class="if-field">
                                <label for="{{ $field }}">{{ $title }} (0–100)</label>
                                <input id="{{ $field }}" type="number" min="0" max="100" step="0.01" name="{{ $field }}" value="{{ old($field, $detail[$field] ?? $penilaian?->{$field} ?? 0) }}">
                            </div>
                        @endforeach
                    </div>
                    <div class="if-field">
                        <label for="general">Catatan umum kepala sekolah</label>
                        <textarea id="general" name="catatan_kepsek" rows="3">{{ old('catatan_kepsek', $detail['catatan_kepsek'] ?? $penilaian?->catatan_kepsek) }}</textarea>
                    </div>
                @endif
            </div>
        </section>
        <div class="if-savebar if-row">
            <div>
                <output id="summary" aria-live="polite"></output>
                <progress class="if-track" value="0" max="{{ $count }}" aria-label="Pertanyaan terisi"></progress>
            </div>
            <div class="if-actions">
                @unless($stage->selesai)
                    <button class="if-btn if-secondary" type="submit" name="aksi" value="draf" formnovalidate>Simpan Draf</button>
                @endunless
                <button class="if-btn" type="submit" name="aksi" value="selesai">{{ $stage->selesai ? 'Simpan Perubahan' : 'Selesaikan Tahap' }}</button>
            </div>
        </div>
    </form>
@endsection
