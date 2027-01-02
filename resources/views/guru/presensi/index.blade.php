@extends('layouts.app')
@section('title', 'Presensi')
@section('subtitle', 'Periksa kehadiran bulanan Anda sebelum menyimpan.')
@section('action')
    <button class="if-btn" type="button" data-open-dialog="unggah">
        @include('layouts.icon', ['icon' => 'upload']) Unggah kehadiran
    </button>
@endsection
@section('content')
    @unless($errors->has('pdf'))
        @include('layouts.feedback')
    @endunless
    @php($prefix = auth()->user()->role->value.'.presensi.')
    <dialog class="if-panel if-dialog if-pad" id="unggah" aria-labelledby="unggah-title">
        <h2 id="unggah-title">Unggah kehadiran bulanan</h2>
        <p>Gunakan laporan asli Detail Kehadiran Pegawai. Periode dibaca otomatis dari PDF.</p>
        <form method="POST" enctype="multipart/form-data" action="{{ route($prefix.'preview') }}" data-save="Membaca PDF…">
            @csrf
            @include('layouts.control', ['control' => [
                'type' => 'file', 'name' => 'pdf', 'label' => 'PDF kehadiran',
                'accept' => '.pdf,application/pdf', 'help' => 'Satu bulan per berkas · Maksimal 5 MB',
            ]])
            <div class="if-actions">
                <button class="if-btn if-secondary" type="button" data-close-dialog>Batal</button>
                <button class="if-btn" type="submit">@include('layouts.icon', ['icon' => 'upload']) Proses PDF</button>
            </div>
        </form>
    </dialog>
    @if($latest = $history->first())
        <section class="if-panel if-pad">
            <h2>Ringkasan {{ $months[$latest->periode_bulan] }} {{ $latest->tahun }}</h2>
            <dl class="if-summary">
                @foreach(['Kehadiran' => $latest->persentase_kehadiran !== null ? $latest->persentase_kehadiran.'%' : '—', 'Hadir' => $latest->hadir, 'Izin' => $latest->izin, 'Sakit' => $latest->sakit, 'Alfa' => $latest->alpha] as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>
    @endif
    <section class="if-panel mt-5">
        <div class="if-pad">
            <h2>Riwayat presensi</h2>
            <form method="GET" class="if-filters">
                <label>Bulan
                    <select name="bulan">
                        <option value="">Semua bulan</option>
                        @foreach($months as $number => $month)
                            <option value="{{ $number }}" @selected(request('bulan') == $number)>{{ $month }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Tahun
                    <input type="number" name="tahun" min="2000" max="9999" placeholder="Semua tahun" value="{{ request('tahun') }}">
                </label>
                <button class="if-btn if-soft" type="submit">Terapkan</button>
                <a class="if-btn if-ghost" href="{{ route($prefix.'index') }}">Atur ulang</a>
            </form>
        </div>
        <table class="if-table">
            <caption class="sr-only">Riwayat kehadiran bulanan</caption>
            <thead><tr>
                @foreach(['Periode','Kehadiran','Hadir','Izin','Sakit','Alfa','Status','Tindakan'] as $label)
                    <th>{{ $label }}</th>
                @endforeach
            </tr></thead>
            <tbody>
                @forelse($history as $record)
                    <tr>
                        <th scope="row">{{ $months[$record->periode_bulan] }} {{ $record->tahun }}</th>
                        <td data-label="Kehadiran">{{ $record->persentase_kehadiran !== null ? $record->persentase_kehadiran.'%' : '—' }}</td>
                        @foreach(['hadir' => 'Hadir','izin' => 'Izin','sakit' => 'Sakit','alpha' => 'Alfa'] as $key => $label)
                            <td data-label="{{ $label }}">{{ $record->$key }}</td>
                        @endforeach
                        <td><span class="if-state is-done">Terkirim</span></td>
                        <td>
                            <div class="if-actions">
                                <a class="if-btn if-soft" href="{{ route($prefix.'show', [$record] + request()->only('bulan','tahun','page')) }}">Detail</a>
                                @if($record->file_pdf)
                                    <a class="if-btn if-secondary" target="_blank" rel="noopener" href="{{ route($prefix.'pdf',$record) }}">PDF ↗</a>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8">Belum ada presensi untuk periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($history->hasPages())<div class="if-pad">{{ $history->links() }}</div>@endif
    </section>
@endsection
