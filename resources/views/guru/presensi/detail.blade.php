@extends('layouts.app')
@section('title', isset($token) ? 'Pratinjau Presensi' : 'Detail Presensi')
@section('content')
<div class="space-y-5">
    @isset($principalView)
        <a href="{{ route(auth()->user()->role->value.'.rekap.index', $filters) }}" class="if-btn if-soft">@include('layouts.icon', ['icon' => 'back']) Rekap kehadiran</a>
        <section class="if-panel if-pad">
            <h2>{{ $record->user->name }}</h2>
            <p class="mt-2 text-sm">Nama pada PDF · {{ $pdfName ?: 'Tidak tersedia' }}</p>
            <p class="text-sm text-slate-500">Unggahan terakhir · {{ $record->updated_at?->format('d/m/Y H:i') ?? '—' }}</p>
        </section>
    @elseif(!isset($token))
        <div class="if-row">
            <a class="if-btn if-soft" href="{{ route(auth()->user()->role->value.'.presensi.index', request()->only('bulan','tahun','page')) }}">@include('layouts.icon', ['icon' => 'back']) Riwayat presensi</a>
            <a href="{{ route(auth()->user()->role->value.'.presensi.index') }}#unggah" class="if-btn if-secondary">Unggah ulang</a>
        </div>
    @endisset
    @if(session('status'))
        <p role="status" class="if-notice">{{ session('status') }}</p>
    @endif
    <section class="if-panel if-pad">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2>{{ \App\Support\PresensiPdf::MONTHS[$summary['periode_bulan']] }} {{ $summary['tahun'] }}</h2>
            @isset($token)
                <span class="if-state">Belum disimpan</span>
            @else
                @if($record->file_pdf)
                    <a class="if-btn if-soft" target="_blank" rel="noopener" href="{{ route(isset($principalView) ? auth()->user()->role->value.'.rekap.pdf' : auth()->user()->role->value.'.presensi.pdf', $record) }}">Lihat PDF asli ↗</a>
                @endif
            @endisset
        </div>
        @isset($identity)
            <p class="mt-3 text-sm">Periksa identitas pada PDF. Presensi akan disimpan ke akun <strong>{{ auth()->user()->name }}</strong>.</p>
            <dl class="if-summary">
                @foreach($identity as $label => $value)
                    <div><dt>{{ $label }}</dt><dd>{{ $value ?: '—' }}</dd></div>
                @endforeach
            </dl>
        @endisset
        <dl class="if-summary">
            @foreach(['Kehadiran di PDF' => isset($summary['persentase_kehadiran']) ? $summary['persentase_kehadiran'].'%' : '—', 'Hari kerja' => $summary['hari_kerja'] ?? '—', 'Hadir' => $summary['hadir'], 'Izin' => $summary['izin'], 'Sakit' => $summary['sakit'], 'Alfa' => $summary['alpha'], 'Terlambat' => \App\Support\PresensiPdf::duration($summary['terlambat_detik']), 'Pulang cepat' => \App\Support\PresensiPdf::duration($summary['pulang_cepat_detik'])] as $label => $value)
                <div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>
            @endforeach
            @foreach(array_diff_key($summary['kategori_absensi'] ?? [], array_flip(['Hadir','Sakit','Izin','Tanpa keterangan'])) as $label => $count)
                <div><dt>{{ $label }}</dt><dd>{{ $count }}</dd></div>
            @endforeach
        </dl>
    </section>
    <section class="if-panel if-pad">
        <h2>Rincian harian</h2>
        <p class="mb-4">Kode di samping jam mengikuti PDF. D = dinas luar, T = terlambat atau pulang cepat, K = tidak cek wajah.</p>
        <div class="overflow-x-auto">
            <table class="if-table if-attendance-days">
                <thead class="bg-slate-50 text-slate-600"><tr>
                    @foreach(['Tanggal','Datang','Pulang','Terlambat','Pulang cepat','Status'] as $label)
                        <th scope="col" class="p-3">{{ $label }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($days as $day)
                        <tr>
                            <td class="p-3">{{ date('d/m/Y',strtotime($day['tanggal'])) }}</td>
                            <td data-label="Datang">{{ $day['jam_datang'] ?? '—' }} {{ $day['kode_pagi'] }}</td>
                            <td data-label="Pulang">{{ $day['jam_pulang'] ?? '—' }} {{ $day['kode_pulang'] }}</td>
                            @foreach(['terlambat_detik','pulang_cepat_detik'] as $key)
                                <td data-label="{{ $key === 'terlambat_detik' ? 'Terlambat' : 'Pulang cepat' }}">{{ $day[$key] ? \App\Support\PresensiPdf::duration($day[$key]) : '—' }}</td>
                            @endforeach
                            <td data-label="Status">{{ $day['status'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-3">Detail harian tidak tersedia.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @isset($token)
        <form method="POST" action="{{ route(auth()->user()->role->value.'.presensi.store') }}" class="if-panel if-savebar if-attendance-actions" data-save>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            @if($replace)
                <label class="if-warning"><input type="checkbox" name="replace" value="1" required> Saya setuju mengganti rekap dan PDF lama untuk periode ini.</label>
            @endif
            <div class="if-actions justify-end">
                <button class="if-btn if-secondary" formaction="{{ route(auth()->user()->role->value.'.presensi.cancel') }}" formnovalidate>Batal / unggah ulang</button>
                <button class="if-btn">Konfirmasi dan simpan</button>
            </div>
        </form>
    @endisset
</div>
@endsection
