@extends('layouts.app')
@section('title','Rekap & Laporan')
@section('content')
<div class="if-reports">
    @include('kepsek.rekap.tabs')
    <section class="if-panel if-pad">
        <div class="if-row if-report-title">
            <div>
                <h2>{{ $title }}</h2>
                <p>{{ $period }}</p>
            </div>
            <nav aria-label="Periode laporan" class="if-switch">
                @foreach(['harian'=>'Harian','bulanan'=>'Bulanan'] as $key=>$label)
                    <a @if($monthly === ($key === 'bulanan')) aria-current="page" @endif class="if-btn" href="{{ route(auth()->user()->role->value.'.rekap.laporan',['laporan'=>$tab,'periode'=>$key,'nama'=>$filters['nama']??null]+($key==='bulanan'?['bulan'=>$date->month,'tahun'=>$date->year]:['tanggal'=>$date->isCurrentMonth()?today()->toDateString():$date->toDateString()])) }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
        @if($errors->any())
            <p class="if-error" role="alert">{{ $errors->first() }}</p>
        @endif
        <form method="get" class="if-filters">
            <input type="hidden" name="periode" value="{{ $monthly?'bulanan':'harian' }}">
            @if($monthly)
                <label>Bulan
                    <select name="bulan">
                        @foreach(\App\Support\PresensiPdf::MONTHS as $key=>$label)
                            <option value="{{ $key }}" @selected($date->month===$key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Tahun<input name="tahun" type="number" required min="2000" max="9998" value="{{ $date->year }}"></label>
            @else
                <label>Tanggal kegiatan<input type="date" name="tanggal" value="{{ $date->toDateString() }}" required></label>
            @endif
            @unless($personal)
                <label>Nama guru<input type="search" name="nama" maxlength="100" placeholder="Cari guru" value="{{ $filters['nama']??'' }}"></label>
            @endunless
            <button class="if-btn if-soft">Terapkan</button>
            <a class="if-btn if-ghost" href="{{ route(auth()->user()->role->value.'.rekap.laporan',['laporan'=>$tab,'periode'=>$monthly?'bulanan':'harian']) }}">Atur ulang</a>
        </form>
        @include('kepsek.rekap.stats')
    </section>
    <section class="if-panel">
        <div class="if-row if-pad">
            <h3>{{ $personal ? 'Kegiatan saya' : 'Daftar guru' }} ({{ $rows->total() }})</h3>
            @include('kepsek.rekap.exports', ['endpoint' => 'unduh', 'parameters' => ['laporan' => $tab] + $filters])
        </div>
        <div class="if-sheet" role="region" aria-label="Tabel laporan" tabindex="0">
            <table class="if-table">
                <caption class="sr-only">{{ $title }} · {{ $period }}</caption>
                <thead><tr>
                    @foreach($headers as $label)<th scope="col">{{ $label }}</th>@endforeach
                    <th scope="col" class="if-open">Aksi</th>
                </tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>
                            @foreach($row['cells'] as $value)<td data-label="{{ $headers[$loop->index] }}">{{ $personal && $loop->last ? \Illuminate\Support\Str::limit($value, 150) : $value }}</td>@endforeach
                            <td class="if-open">
                                @if($row['id'])
                                    <a class="if-btn if-soft" href="{{ route(auth()->user()->role->value.'.rekap.detail',['laporan'=>$tab,'id'=>$row['id']]+$filters) }}">Detail</a>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($headers)+1 }}">{{ $personal ? 'Belum ada jurnal pada periode ini.' : 'Tidak ada guru yang sesuai dengan pencarian.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="if-caption">{{ $note }}</p>
        @if($rows->hasPages())<div class="if-pad">{{ $rows->links() }}</div>@endif
    </section>
</div>
@endsection
