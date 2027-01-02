@extends('layouts.app')
@section('title','Rekap & Laporan')
@section('content')
@php
    $tasks = $tab === 'penugasan';

    $params = ['laporan'=>$tab] + $filters;
    $mode = $byEmployee ?? false;
@endphp
<div class="if-reports">
    @include('kepsek.rekap.tabs')
    <section class="if-panel if-pad">
        <div class="if-row if-report-title">
            <div>
                <h2>{{ $title }}</h2>
                <p>{{ $period }}</p>
            </div>
            @if($tasks && !$personal)
                <nav aria-label="Tampilan penugasan" class="if-switch">
                    @foreach(['daftar'=>'Daftar tugas','pegawai'=>'Per pegawai'] as $key=>$label)
                        <a @if($mode === ($key === 'pegawai')) aria-current="page" @endif href="{{ route(auth()->user()->role->value.'.rekap.laporan', ['tampilan'=>$key,'page'=>1]+$params) }}" class="if-btn">{{ $label }}</a>
                    @endforeach
                </nav>
            @endif
        </div>
        @if($errors->any())
            <p class="if-error" role="alert">{{ $errors->first() }}</p>
        @endif
        <form method="get" class="if-filters">
            @if($tasks)
                @unless($personal)
                    <input type="hidden" name="tampilan" value="{{ $mode?'pegawai':'daftar' }}">
                @endunless
                <label>Periode
                    <select name="periode" onchange="this.form.querySelectorAll('[data-period]').forEach(el=>{el.hidden=el.dataset.period!==this.value;el.disabled=el.hidden})">
                        <option value="bulanan" @selected(!$semester)>Bulanan</option>
                        <option value="semester" @selected($semester)>Semester</option>
                    </select>
                </label>
                <fieldset data-period="bulanan" @if($semester) hidden disabled @endif>
                    <label>Bulan<select name="bulan">
                        @foreach(\App\Support\PresensiPdf::MONTHS as $key=>$label)
                            <option value="{{ $key }}" @selected($month===$key)>{{ $label }}</option>
                        @endforeach
                    </select></label>
                </fieldset>
                <fieldset data-period="bulanan" @if($semester) hidden disabled @endif>
                    <label>Tahun<input type="number" name="tahun" min="2000" max="9998" required value="{{ $year }}"></label>
                </fieldset>
                <fieldset data-period="semester" @unless($semester) hidden disabled @endunless>
                    <label>Awal tahun ajaran<input type="number" name="ajaran" min="1999" max="9997" required value="{{ $academic }}"></label>
                </fieldset>
            @else
                <label>Tahun ajaran<select name="ajaran">
                    @foreach($years as $year)
                        <option @selected($academic===$year)>{{ $year }}</option>
                    @endforeach
                </select></label>
            @endif
            <fieldset data-period="semester" @if($tasks && !$semester) hidden disabled @endif>
                <label>Semester<select name="semester">
                    @foreach(['Ganjil','Genap'] as $option)
                        <option @selected($term===$option)>{{ $option }}</option>
                    @endforeach
                </select></label>
            </fieldset>
            @if($tasks)
                @unless($personal)
                    <label>Peran<select name="role">
                        <option value="">Semua peran</option>
                        <option value="guru" @selected(request('role')==='guru')>Guru</option>
                        <option value="staff" @selected(request('role')==='staff')>Staff</option>
                    </select></label>
                @endunless
                <label>Jenis tugas<select name="jenis">
                    <option value="">Semua jenis</option>
                    @foreach(\App\Support\RekapPenugasan::TYPES as $type)
                        <option @selected(request('jenis')===$type)>{{ $type }}</option>
                    @endforeach
                </select></label>
            @else
                <label>Kelas<select name="kelas">
                    <option value="">Semua kelas</option>
                    @foreach($classes as $class)
                        <option @selected(request('kelas')===$class)>{{ $class }}</option>
                    @endforeach
                </select></label>
            @endif
            <label>Status<select name="status">
                <option value="">Semua status</option>
                @foreach($statuses as $status)
                    <option @selected(request('status')===$status)>{{ $status }}</option>
                @endforeach
            </select></label>
            @if($personal && $tasks)
                <label>Cari penugasan<input type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}"></label>
            @endif
            @unless($personal)
                <label>Nama {{ $tasks?'pegawai':'guru' }}<input type="search" placeholder="Cari nama" name="nama" value="{{ request('nama') }}" maxlength="100"></label>
            @endunless
            <div class="if-actions">
                <button class="if-btn if-soft">Terapkan</button>
                <a class="if-btn if-ghost" href="{{ route(auth()->user()->role->value.'.rekap.laporan',['laporan'=>$tab]+($mode?['tampilan'=>'pegawai']:[])) }}">Atur ulang</a>
            </div>
        </form>
        <section class="if-report-summary">
            @if($personal && !$tasks && $assessed->count() > 1)
                <nav class="if-switch" aria-label="Pilih hasil supervisi">
                    @foreach($assessed as $assessment)
                        <a @if($selected['id'] === $assessment['id']) aria-current="page" @endif href="{{ route('guru.rekap.laporan', ['jadwal'=>$assessment['id']]+$params) }}" class="if-btn">{{ $assessment['cells'][0] }} · {{ $assessment['stages']['perencanaan']['date'] }}</a>
                    @endforeach
                </nav>
            @endif
            @include('kepsek.rekap.stats')
            @isset($progress)
                <div class="if-row"><span>{{ $stats['Selesai'] }} dari {{ $stats['Total guru'] }} guru selesai</span><strong>{{ $progress }}%</strong></div>
                <progress aria-label="Progres supervisi" class="if-track" max="100" value="{{ $progress }}"></progress>
            @endisset
            <p class="if-caption">{{ $note }}</p>
        </section>
    </section>
    <section class="if-panel">
        <div class="if-row if-pad">
            <h3>{{ $mode?'Pegawai':($tasks?'Penugasan':'Hasil supervisi') }} ({{ $rows->total() }})</h3>
            @include('kepsek.rekap.exports', ['endpoint' => 'unduh', 'parameters' => $params])
        </div>
        <div class="if-sheet" role="region" aria-label="Tabel laporan" tabindex="0">
            <table class="{{ $tasks && !$mode ? 'if-table if-task-report' : 'if-data' }}">
                <caption class="sr-only">{{ $title }} · {{ $period }}</caption>
                <thead><tr>
                    @foreach($headers as $label)<th scope="col">{{ $label === 'Role' ? 'Peran' : $label }}</th>@endforeach
                    @unless($mode)<th scope="col">Aksi</th>@endunless
                </tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @foreach($row['cells'] as $index=>$value)
                                <td data-label="{{ $headers[$index] === 'Role' ? 'Peran' : $headers[$index] }}">
                                    @if(!$mode && $loop->last)
                                        <span class="if-state {{ ($row['status'] ?? $value) === $statuses[2] ? 'is-done' : '' }}">{{ $value }}</span>
                                    @elseif(!$tasks && $index >= ($personal ? 1 : 2))
                                        @php([$score, $date] = explode("\n", $value, 2))
                                        <span class="font-semibold">{{ $score }}</span>
                                        <span class="block">{{ $date }}</span>
                                    @elseif($tasks && !$mode && $index===($personal ? 1 : 3))
                                        <p>{{ \Illuminate\Support\Str::limit($value,100) }}</p>
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            @endforeach
                            @unless($mode)
                                <td class="if-open">
                                    @if($row['id'])
                                        <a class="if-btn if-soft" href="{{ route(auth()->user()->role->value.'.rekap.detail',['id'=>$row['id']]+$params) }}">Detail</a>
                                    @else
                                        —
                                    @endif
                                </td>
                            @endunless
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($headers)+($mode?0:1) }}">Tidak ada data yang sesuai dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->hasPages())<div class="if-pad">{{ $rows->links() }}</div>@endif
    </section>
</div>
@endsection
