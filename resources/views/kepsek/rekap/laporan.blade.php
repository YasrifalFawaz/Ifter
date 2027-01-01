@extends('layouts.app')
@section('title','Rekap & Laporan')
@section('content')
@php
    $tasks = $tab === 'penugasan';
    $select = 'mt-1 block w-full rounded-lg border border-slate-200 bg-white p-2';
    $params = ['laporan'=>$tab] + $filters;
    $mode = $byEmployee ?? false;
@endphp
<div class="space-y-5">
    @include('kepsek.rekap.tabs')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-school-navy">{{ $title }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $period }}</p>
        </div>
        @if($tasks && !$personal)
            <nav class="flex gap-1 rounded-xl border border-slate-200 bg-white p-1 text-sm font-semibold">
                @foreach(['daftar'=>'Daftar tugas','pegawai'=>'Per pegawai'] as $key=>$label)
                    <a href="{{ route(auth()->user()->role->value.'.rekap.laporan', ['tampilan'=>$key,'page'=>1]+$params) }}" class="rounded-lg px-3 py-2 {{ $mode===($key==='pegawai') ? 'bg-school-navy text-white':'text-slate-600' }}">{{ $label }}</a>
                @endforeach
            </nav>
        @endif
    </div>
    @if($errors->any())
        <p class="rounded-xl bg-red-50 p-4 text-red-800" role="alert">{{ $errors->first() }}</p>
    @endif
    <form method="get" class="grid grid-cols-2 items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-sm md:grid-cols-3 xl:grid-cols-5">
        @if($tasks)
            @unless($personal)
                <input type="hidden" name="tampilan" value="{{ $mode?'pegawai':'daftar' }}">
            @endunless
            <label>Periode
                <select name="periode" class="{{ $select }}" onchange="this.form.querySelectorAll('[data-period]').forEach(el=>{el.hidden=el.dataset.period!==this.value;el.disabled=el.hidden})">
                    <option value="bulanan" @selected(!$semester)>Bulanan</option>
                    <option value="semester" @selected($semester)>Semester</option>
                </select>
            </label>
            <fieldset data-period="bulanan" @if($semester) hidden disabled @endif>
                <label>Bulan<select name="bulan" class="{{ $select }}">
                    @foreach(\App\Support\PresensiPdf::MONTHS as $key=>$label)
                        <option value="{{ $key }}" @selected($month===$key)>{{ $label }}</option>
                    @endforeach
                </select></label>
            </fieldset>
            <fieldset data-period="bulanan" @if($semester) hidden disabled @endif>
                <label>Tahun<input type="number" name="tahun" min="2000" max="9998" class="{{ $select }}" required value="{{ $year }}"></label>
            </fieldset>
            <fieldset data-period="semester" @unless($semester) hidden disabled @endunless>
                <label>Awal tahun ajaran<input type="number" name="ajaran" min="1999" max="9997" class="{{ $select }}" required value="{{ $academic }}"></label>
            </fieldset>
        @else
            <label>Tahun ajaran<select name="ajaran" class="{{ $select }}">
                @foreach($years as $year)
                    <option @selected($academic===$year)>{{ $year }}</option>
                @endforeach
            </select></label>
        @endif
        <fieldset data-period="semester" @if($tasks && !$semester) hidden disabled @endif>
            <label>Semester<select name="semester" class="{{ $select }}">
                @foreach(['Ganjil','Genap'] as $option)
                    <option @selected($term===$option)>{{ $option }}</option>
                @endforeach
            </select></label>
        </fieldset>
        @if($tasks)
            @unless($personal)
                <label>Role<select name="role" class="{{ $select }}">
                    <option value="">Semua pegawai</option>
                    <option value="guru" @selected(request('role')==='guru')>Guru</option>
                    <option value="staff" @selected(request('role')==='staff')>Staff</option>
                </select></label>
            @endunless
            <label>Jenis tugas<select name="jenis" class="{{ $select }}">
                <option value="">Semua jenis</option>
                @foreach(\App\Support\RekapPenugasan::TYPES as $type)
                    <option @selected(request('jenis')===$type)>{{ $type }}</option>
                @endforeach
            </select></label>
        @else
            <label>Kelas<select name="kelas" class="{{ $select }}">
                <option value="">Semua kelas</option>
                @foreach($classes as $class)
                    <option @selected(request('kelas')===$class)>{{ $class }}</option>
                @endforeach
            </select></label>
        @endif
        <label>Status<select name="status" class="{{ $select }}">
            <option value="">Semua status</option>
            @foreach($statuses as $status)
                <option @selected(request('status')===$status)>{{ $status }}</option>
            @endforeach
        </select></label>
        @if($personal && $tasks)
            <label>Cari penugasan<input type="search" name="q" class="{{ $select }}" maxlength="100" value="{{ $filters['q'] ?? '' }}"></label>
        @endif
        @unless($personal)
            <label>Nama {{ $tasks?'pegawai':'guru' }}<input class="{{ $select }}" type="search" placeholder="Cari nama" name="nama" value="{{ request('nama') }}" maxlength="100"></label>
        @endunless
        <div class="flex flex-wrap items-center gap-3">
            <button class="rounded-lg bg-school-navy px-4 py-2 text-white">Terapkan</button>
            <a href="{{ route(auth()->user()->role->value.'.rekap.laporan',['laporan'=>$tab]+($mode?['tampilan'=>'pegawai']:[])) }}">Reset</a>
        </div>
    </form>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        @if($personal && !$tasks && $assessed->count() > 1)
            <nav class="mb-4 flex flex-wrap gap-3 text-sm" aria-label="Pilih hasil supervisi">
                @foreach($assessed as $assessment)
                    <a href="{{ route('guru.rekap.laporan', ['jadwal'=>$assessment['id']]+$params) }}" class="rounded-lg px-3 py-2 {{ $selected['id']===$assessment['id'] ? 'bg-school-navy text-white' : 'bg-slate-100 text-school-navy' }}">{{ $assessment['cells'][0] }} · {{ $assessment['stages']['perencanaan']['date'] }}</a>
                @endforeach
            </nav>
        @endif
        <dl class="grid gap-4 {{ $personal && !$tasks ? 'sm:grid-cols-3' : 'grid-cols-2 sm:grid-cols-4' }}">
            @foreach($stats as $label=>$value)
                <div>
                    <dt class="text-xs text-slate-500">{{ $label }}</dt>
                    <dd class="mt-1 text-2xl font-bold {{ $label===$statuses[2]?'text-emerald-700':($label===$statuses[0]?'text-school-crimson':'text-school-navy') }}">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        @isset($progress)
            <div class="mt-4 flex justify-between border-t border-slate-100 pt-3 text-sm"><span>{{ $stats['Selesai'] }} dari {{ $stats['Total guru'] }} guru selesai</span><strong>{{ $progress }}%</strong></div>
            <progress class="h-2 w-full accent-emerald-600" max="100" value="{{ $progress }}"></progress>
        @endisset
        <p class="mt-3 text-xs text-slate-500">{{ $note }}</p>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-bold text-school-navy">{{ $mode?'Pegawai':($tasks?'Penugasan':'Hasil supervisi') }} ({{ $rows->total() }})</h3>
            @if($rows->total())
                <div class="flex flex-wrap gap-2">
                    @foreach(['pdf'=>'PDF','xlsx'=>'Excel'] as $format=>$label)
                        <a class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-school-navy hover:bg-slate-50" href="{{ route(auth()->user()->role->value.'.rekap.unduh',['format'=>$format]+$params) }}">Unduh {{ $label }}</a>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead class="bg-slate-50 text-slate-600"><tr>
                    @foreach($headers as $label)<th class="p-3">{{ $label }}</th>@endforeach
                    @unless($mode)<th class="p-3">Aksi</th>@endunless
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50">
                            @foreach($row['cells'] as $index=>$value)
                                <td class="p-3">
                                    @if(!$mode && $loop->last)
                                        <span class="rounded-full px-2 py-1 text-xs font-semibold {{ ($row['status'] ?? $value)===$statuses[2]?'bg-emerald-50 text-emerald-800':($value===$statuses[0]?'bg-red-50 text-red-800':'bg-amber-50 text-amber-800') }}">{{ $value }}</span>
                                    @elseif(!$tasks && $index >= ($personal ? 1 : 2))
                                        @php([$score, $date] = explode("\n", $value, 2))
                                        <span class="font-semibold {{ $score==='Draf'?'text-amber-700':'text-school-navy' }}">{{ $score }}</span>
                                        <span class="mt-1 block text-xs text-slate-500">{{ $date }}</span>
                                    @elseif($tasks && !$mode && $index===($personal ? 1 : 3))
                                        <p class="w-56 whitespace-normal break-words">{{ \Illuminate\Support\Str::limit($value,100) }}</p>
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            @endforeach
                            @unless($mode)
                                <td class="p-3">
                                    @if($row['id'])
                                        <a class="font-semibold text-school-crimson" href="{{ route(auth()->user()->role->value.'.rekap.detail',['id'=>$row['id']]+$params) }}">Detail</a>
                                    @else
                                        —
                                    @endif
                                </td>
                            @endunless
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($headers)+($mode?0:1) }}" class="p-6 text-center text-slate-500">Tidak ada data yang sesuai dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $rows->links() }}
    </section>
</div>
@endsection
