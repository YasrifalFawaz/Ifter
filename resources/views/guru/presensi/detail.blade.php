@extends('layouts.app')
@section('title', isset($token) ? 'Pratinjau Presensi' : 'Detail Presensi')
@section('content')
<div class="space-y-5">
    @isset($principalView)
        <a href="{{ route(auth()->user()->role->value.'.rekap.index', $filters) }}" class="text-sm font-semibold text-school-navy">← Rekap kehadiran</a>
        <section class="rounded-2xl border border-slate-200 bg-white p-5">
            <h2 class="text-xl font-bold text-school-navy">{{ $record->user->name }}</h2>
            <p class="mt-2 text-sm">Nama pada PDF · {{ $pdfName ?: 'Tidak tersedia' }}</p>
            <p class="text-sm text-slate-500">Unggahan terakhir · {{ $record->updated_at?->format('d/m/Y H:i') ?? '—' }}</p>
        </section>
    @endisset
    @if(session('status'))
        <p role="status" class="rounded-xl bg-emerald-50 p-4 text-emerald-800">{{ session('status') }}</p>
    @endif
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-bold text-school-navy">{{ \App\Support\PresensiPdf::MONTHS[$summary['periode_bulan']] }} {{ $summary['tahun'] }}</h2>
            @isset($token)
                <span class="rounded-full bg-amber-50 px-3 py-1 text-sm text-amber-800">Belum disimpan</span>
            @else
                @if($record->file_pdf)
                    <a class="font-semibold text-school-crimson" target="_blank" rel="noopener" href="{{ route(isset($principalView) ? auth()->user()->role->value.'.rekap.pdf' : auth()->user()->role->value.'.presensi.pdf', $record) }}">Lihat PDF asli ↗</a>
                @endif
            @endisset
        </div>
        @isset($identity)
            <p class="mt-3 text-sm">Periksa identitas pada PDF. Presensi akan disimpan ke akun <strong>{{ auth()->user()->name }}</strong>.</p>
            <dl class="mt-3 flex flex-wrap gap-6 rounded-xl bg-slate-50 p-4 text-sm">
                @foreach($identity as $label => $value)
                    <div><dt class="text-slate-500">{{ $label }}</dt><dd class="font-semibold">{{ $value ?: '—' }}</dd></div>
                @endforeach
            </dl>
        @endisset
        <dl class="mt-5 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
            @foreach(['Kehadiran di PDF' => isset($summary['persentase_kehadiran']) ? $summary['persentase_kehadiran'].'%' : '—', 'Hari kerja' => $summary['hari_kerja'] ?? '—', 'Hadir' => $summary['hadir'], 'Izin' => $summary['izin'], 'Sakit' => $summary['sakit'], 'Alfa' => $summary['alpha'], 'Terlambat' => \App\Support\PresensiPdf::duration($summary['terlambat_detik']), 'Pulang cepat' => \App\Support\PresensiPdf::duration($summary['pulang_cepat_detik'])] as $label => $value)
                <div><dt class="text-slate-500">{{ $label }}</dt><dd class="mt-1 text-lg font-bold text-school-navy">{{ $value }}</dd></div>
            @endforeach
            @foreach(array_diff_key($summary['kategori_absensi'] ?? [], array_flip(['Hadir','Sakit','Izin','Tanpa keterangan'])) as $label => $count)
                <div><dt>{{ $label }}</dt><dd class="text-lg font-bold">{{ $count }}</dd></div>
            @endforeach
        </dl>
    </section>
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="font-bold">Rincian harian</h2>
        <p class="my-3 text-xs text-slate-500">Kode di samping jam mengikuti PDF. D = dinas luar, T = terlambat atau pulang cepat, K = tidak cek wajah.</p>
        <div class="overflow-x-auto">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead class="bg-slate-50 text-slate-600"><tr>
                    @foreach(['Tanggal','Datang','Pulang','Terlambat','Pulang cepat','Status'] as $label)
                        <th class="p-3">{{ $label }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($days as $day)
                        <tr>
                            <td class="p-3">{{ date('d/m/Y',strtotime($day['tanggal'])) }}</td>
                            <td class="p-3">{{ $day['jam_datang'] ?? '—' }} {{ $day['kode_pagi'] }}</td>
                            <td class="p-3">{{ $day['jam_pulang'] ?? '—' }} {{ $day['kode_pulang'] }}</td>
                            @foreach(['terlambat_detik','pulang_cepat_detik'] as $key)
                                <td class="p-3 text-school-crimson">{{ $day[$key] ? \App\Support\PresensiPdf::duration($day[$key]) : '—' }}</td>
                            @endforeach
                            <td class="p-3 font-semibold">{{ $day['status'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="p-3">Detail harian tidak tersedia.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @isset($token)
        <form method="POST" action="{{ route(auth()->user()->role->value.'.presensi.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            @if($replace)
                <label class="block rounded-xl bg-amber-50 p-4 text-sm text-amber-900"><input type="checkbox" name="replace" value="1" required> Saya setuju mengganti rekap dan PDF lama untuk periode ini.</label>
            @endif
            <div class="flex flex-wrap justify-end gap-3 text-sm font-semibold">
                <button class="rounded-xl border border-slate-300 px-4 py-3" formaction="{{ route(auth()->user()->role->value.'.presensi.cancel') }}" formnovalidate>Batal / unggah ulang</button>
                <button class="rounded-xl bg-school-navy px-4 py-3 text-white">Konfirmasi dan simpan</button>
            </div>
        </form>
    @elseif(!isset($principalView))
        <div class="flex justify-between text-sm font-semibold">
            <a href="{{ route(auth()->user()->role->value.'.presensi.index') }}">← Riwayat presensi</a>
            <a href="{{ route(auth()->user()->role->value.'.presensi.index') }}#unggah" class="text-school-crimson">Unggah ulang</a>
        </div>
    @endisset
</div>
@endsection
