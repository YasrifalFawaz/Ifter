@extends('layouts.app')
@section('title', 'Rekap & Laporan')
@section('content')
<div class="space-y-5">
    @include('kepsek.rekap.tabs', ['tab'=>'kehadiran'])
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-school-navy">{{ $personal ? 'Rekap kehadiran saya' : 'Rekap kehadiran sekolah' }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $period }}</p>
        </div>
        <nav class="flex gap-1 rounded-xl border border-slate-200 bg-white p-1 text-sm font-semibold">
            @foreach(['bulanan'=>'Bulanan','semester'=>'Semester'] as $key=>$label)
                <a class="rounded-lg px-4 py-2 {{ $semester === ($key === 'semester') ? 'bg-school-navy text-white' : 'text-slate-600' }}" href="{{ route(auth()->user()->role->value.'.rekap.index',['jenis'=>$key]) }}">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
    @if($errors->any())
        <p role="alert" class="rounded-xl bg-red-50 p-4 text-red-800">{{ $errors->first() }}</p>
    @endif
    <form method="get" class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 text-sm">
        <input type="hidden" name="jenis" value="{{ $semester ? 'semester' : 'bulanan' }}">
        @if($semester)
            <label>Semester
                <select class="mt-1 block rounded-lg border border-slate-200 p-2" name="semester">
                    <option value="ganjil" @selected($ganjil)>Ganjil</option>
                    <option value="genap" @selected(!$ganjil)>Genap</option>
                </select>
            </label>
            <label>Awal tahun ajaran
                <input class="mt-1 block w-32 rounded-lg border border-slate-200 p-2" name="ajaran" type="number" min="1999" max="9998" required value="{{ $academic }}">
            </label>
        @else
            <label>Bulan
                <select class="mt-1 block rounded-lg border border-slate-200 p-2" name="bulan">
                    @foreach(\App\Support\PresensiPdf::MONTHS as $key=>$label)
                        <option value="{{ $key }}" @selected($months[0]===$key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label>Tahun
                <input class="mt-1 block w-24 rounded-lg border border-slate-200 p-2" name="tahun" type="number" min="2000" max="9999" required value="{{ $year }}">
            </label>
            @unless($personal)
                <label>Status
                    <select class="mt-1 block rounded-lg border border-slate-200 p-2" name="status">
                        <option value="">Semua status</option>
                        <option value="sudah" @selected(request('status')==='sudah')>Sudah Upload</option>
                        <option value="belum" @selected(request('status')==='belum')>Belum Upload</option>
                    </select>
                </label>
            @endunless
        @endif
        @unless($personal)
            <label class="min-w-40 flex-1">Nama pegawai
                <input class="mt-1 block w-full rounded-lg border border-slate-200 p-2" name="nama" maxlength="100" placeholder="Cari pegawai" value="{{ request('nama') }}">
            </label>
        @endunless
        <button class="rounded-lg bg-school-navy px-4 py-2 text-white">Terapkan</button>
        <a class="p-2 text-slate-600" href="{{ route(auth()->user()->role->value.'.rekap.index',['jenis'=>$semester?'semester':'bulanan']) }}">Reset</a>
    </form>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            @foreach($stats as $label=>$value)
                <div>
                    <dt class="text-xs text-slate-500">{{ $label }}</dt>
                    <dd class="mt-1 text-2xl font-bold {{ $loop->index===1 ? 'text-emerald-700' : ($loop->index===2 ? 'text-school-crimson' : 'text-school-navy') }}">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
        <div class="mt-4 flex justify-between gap-3 border-t border-slate-100 pt-4 text-sm">
            <span>{{ $uploaded }} dari {{ $expected }} laporan bulanan {{ $personal ? 'Anda' : 'kepala sekolah dan guru' }} terkumpul</span>
            <strong>{{ $progress }}%</strong>
        </div>
        <progress class="h-2 w-full accent-emerald-600" max="100" value="{{ $progress }}"></progress>
        @if($semester)
            <p class="mt-2 text-xs text-slate-500">{{ $personal ? 'Rata-rata muncul setelah enam persentase bulanan tersedia.' : 'Rata-rata hanya mencakup pegawai dengan enam persentase bulanan. Pilih angka pada kolom bulan untuk melihat rincian.' }}</p>
        @endif
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-4">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-bold text-school-navy">{{ $personal ? 'Rincian kehadiran' : 'Daftar pegawai ('.$rows->total().')' }}</h3>
            @if($rows->total())
                <div class="flex flex-wrap gap-2">
                    @foreach(['pdf'=>'PDF','xlsx'=>'Excel'] as $format=>$label)
                        <a class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-school-navy hover:bg-slate-50" href="{{ route(auth()->user()->role->value.'.rekap.export',['format'=>$format]+$filters) }}">Unduh {{ $label }}</a>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead class="bg-slate-50 text-slate-600"><tr>
                    @foreach($headers as $label)
                        <th class="p-3">{{ $label }}</th>
                    @endforeach
                    @unless($semester && !$personal)<th class="p-3">Aksi</th>@endunless
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $row)
                        <tr class="hover:bg-slate-50">
                            @foreach($row['cells'] as $key=>$value)
                                <td class="p-3">
                                    @if((!$semester || $personal) && $loop->last)
                                        <span class="rounded-full px-2 py-1 text-xs font-semibold {{ $row['count'] ? 'bg-emerald-50 text-emerald-800' : 'bg-red-50 text-red-800' }}">{{ $value }}</span>
                                    @elseif(!$personal && isset($row['links'][$key]))
                                        <a class="font-semibold text-school-navy underline underline-offset-4" href="{{ route(auth()->user()->role->value.'.rekap.show',['id'=>$row['links'][$key]]+$filters) }}">{{ $value }}</a>
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            @endforeach
                            @unless($semester && !$personal)
                                <td class="space-x-2 p-3 font-semibold text-school-crimson">
                                    @if($row['count'])
                                        <a href="{{ route(auth()->user()->role->value.'.rekap.show',['id'=>$row['links'][0]]+$filters) }}">Detail</a>
                                        @if($row['pdf'])
                                            <a href="{{ route(auth()->user()->role->value.'.rekap.pdf',$row['pdf']) }}" target="_blank" rel="noopener">PDF ↗</a>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            @endunless
                        </tr>
                    @empty
                        <tr><td colspan="9" class="p-6 text-center text-slate-500">Tidak ada pegawai yang sesuai dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @unless($semester && !$personal)<p class="my-3 text-xs text-slate-500">DL = dinas luar. Persentase kehadiran mengikuti PDF asli.</p>@endunless
        {{ $rows->links() }}
    </section>
</div>
@endsection
