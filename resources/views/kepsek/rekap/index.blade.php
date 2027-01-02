@extends('layouts.app')
@section('title', 'Rekap & Laporan')
@section('content')
<div class="if-reports">
    @include('kepsek.rekap.tabs', ['tab'=>'kehadiran'])
    <section class="if-panel if-pad">
        <div class="if-row if-report-title">
            <div>
                <h2>{{ $personal ? 'Rekap kehadiran saya' : 'Rekap kehadiran sekolah' }}</h2>
                <p>{{ $period }}</p>
            </div>
            <nav aria-label="Periode laporan" class="if-switch">
                @foreach(['bulanan'=>'Bulanan','semester'=>'Semester'] as $key=>$label)
                    <a @if($semester === ($key === 'semester')) aria-current="page" @endif class="if-btn" href="{{ route(auth()->user()->role->value.'.rekap.index',['jenis'=>$key]) }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
        @if($errors->any())
            <p role="alert" class="if-error">{{ $errors->first() }}</p>
        @endif
        <form method="get" class="if-filters">
            <input type="hidden" name="jenis" value="{{ $semester ? 'semester' : 'bulanan' }}">
            @if($semester)
                <label>Semester
                    <select name="semester">
                        <option value="ganjil" @selected($ganjil)>Ganjil</option>
                        <option value="genap" @selected(!$ganjil)>Genap</option>
                    </select>
                </label>
                <label>Awal tahun ajaran
                    <input name="ajaran" type="number" min="1999" max="9998" required value="{{ $academic }}">
                </label>
            @else
                <label>Bulan
                    <select name="bulan">
                        @foreach(\App\Support\PresensiPdf::MONTHS as $key=>$label)
                            <option value="{{ $key }}" @selected($months[0]===$key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Tahun
                    <input name="tahun" type="number" min="2000" max="9999" required value="{{ $year }}">
                </label>
                @unless($personal)
                    <label>Status
                        <select name="status">
                            <option value="">Semua status</option>
                            <option value="sudah" @selected(request('status')==='sudah')>Sudah Upload</option>
                            <option value="belum" @selected(request('status')==='belum')>Belum Upload</option>
                        </select>
                    </label>
                @endunless
            @endif
            @unless($personal)
                <label>Nama pegawai
                    <input name="nama" maxlength="100" placeholder="Cari pegawai" value="{{ request('nama') }}">
                </label>
            @endunless
            <button class="if-btn if-soft">Terapkan</button>
            <a class="if-btn if-ghost" href="{{ route(auth()->user()->role->value.'.rekap.index',['jenis'=>$semester?'semester':'bulanan']) }}">Atur ulang</a>
        </form>
        <section class="if-report-summary">
            @include('kepsek.rekap.stats')
            <div class="if-row">
                <span>{{ $uploaded }} dari {{ $expected }} laporan bulanan {{ $personal ? 'Anda' : 'kepala sekolah dan guru' }} terkumpul</span>
                <strong>{{ $progress }}%</strong>
            </div>
            <progress aria-label="Progres laporan" class="if-track" max="100" value="{{ $progress }}"></progress>
            @if($semester)
                <p class="if-caption">{{ $personal ? 'Rata-rata muncul setelah enam persentase bulanan tersedia.' : 'Rata-rata hanya mencakup pegawai dengan enam persentase bulanan. Pilih angka pada kolom bulan untuk melihat rincian.' }}</p>
            @endif
        </section>
    </section>
    <section class="if-panel">
        <div class="if-row if-pad">
            <h3>{{ $personal ? 'Rincian kehadiran' : 'Daftar pegawai ('.$rows->total().')' }}</h3>
            @include('kepsek.rekap.exports', ['endpoint' => 'export', 'parameters' => $filters])
        </div>
        <div class="if-sheet" role="region" aria-label="Tabel laporan" tabindex="0">
            <table class="if-data">
                <caption class="sr-only">{{ 'Rekap kehadiran' }} · {{ $period }}</caption>
                <thead><tr>
                    @foreach($headers as $label)
                        <th scope="col">{{ $label }}</th>
                    @endforeach
                    @unless($semester && !$personal)<th scope="col">Aksi</th>@endunless
                </tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @foreach($row['cells'] as $key=>$value)
                                <td>
                                    @if((!$semester || $personal) && $loop->last)
                                        <span class="if-state {{ $row['count'] ? 'is-done' : '' }}">{{ $value }}</span>
                                    @elseif(!$personal && isset($row['links'][$key]))
                                        <a class="if-btn if-ghost" href="{{ route(auth()->user()->role->value.'.rekap.show',['id'=>$row['links'][$key]]+$filters) }}">{{ $value }}</a>
                                    @else
                                        {{ $value }}
                                    @endif
                                </td>
                            @endforeach
                            @unless($semester && !$personal)
                                <td class="if-open">
                                    @if($row['count'])
                                        <a class="if-btn if-soft" href="{{ route(auth()->user()->role->value.'.rekap.show',['id'=>$row['links'][0]]+$filters) }}">Detail</a>
                                        @if($row['pdf'])
                                            <a class="if-btn if-ghost" href="{{ route(auth()->user()->role->value.'.rekap.pdf',$row['pdf']) }}" target="_blank" rel="noopener">PDF ↗</a>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                            @endunless
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($headers) + ($semester && !$personal ? 0 : 1) }}">Tidak ada pegawai yang sesuai dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @unless($semester && !$personal)<p class="if-caption">DL = dinas luar. Persentase kehadiran mengikuti PDF asli.</p>@endunless
        @if($rows->hasPages())<div class="if-pad">{{ $rows->links() }}</div>@endif
    </section>
</div>
@endsection
