@extends('layouts.app')
@section('title', 'Presensi / Kehadiran')
@section('content')
<div class="space-y-5">
    @if($errors->any())
        <p role="alert" class="rounded-xl bg-red-50 p-4 text-red-800">{{ $errors->first() }}</p>
    @endif
    <section id="unggah" class="rounded-2xl border border-slate-200 bg-white p-5">
        <h2 class="font-bold text-school-navy">Unggah kehadiran bulanan</h2>
        <p class="mt-1 text-sm text-slate-500">Gunakan laporan asli Detail Kehadiran Pegawai. Periode akan dibaca otomatis. Periksa hasilnya sebelum menyimpan.</p>
        <form id="upload" class="mt-4 flex flex-col gap-3 sm:flex-row" method="POST" enctype="multipart/form-data" action="{{ route(auth()->user()->role->value.'.presensi.preview') }}">
            @csrf
            <label class="relative min-w-0 flex-1 cursor-pointer rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-5 text-center text-sm focus-within:ring-2">
                <span id="filename" class="block break-all font-semibold text-school-navy">Pilih atau tarik PDF ke sini</span>
                <span class="text-xs text-slate-500">Maksimal 5 MB · Satu bulan per berkas</span>
                <input type="file" name="pdf" accept=".pdf,application/pdf" required class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
            </label>
            <button class="self-end rounded-xl bg-school-navy px-5 py-3 text-sm font-semibold text-white disabled:opacity-60">Proses PDF</button>
        </form>
    </section>
    @if($latest = $history->first())
        <section>
            <h2 class="mb-3 text-sm font-semibold text-slate-600">Ringkasan {{ $months[$latest->periode_bulan] }} {{ $latest->tahun }}</h2>
            <dl class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                @foreach(['Kehadiran' => $latest->persentase_kehadiran !== null ? $latest->persentase_kehadiran.'%' : '—', 'Hadir' => $latest->hadir, 'Izin' => $latest->izin, 'Sakit' => $latest->sakit, 'Alfa' => $latest->alpha] as $label => $value)
                    <div class="rounded-2xl border border-slate-200 bg-white p-4"><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="mt-1 text-2xl font-bold text-school-navy">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>
    @endif
    <section class="rounded-2xl border border-slate-200 bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-bold text-school-navy">Riwayat presensi</h2>
            <form class="flex flex-wrap items-center gap-2 text-sm" method="GET">
                <select aria-label="Bulan" name="bulan" class="rounded-lg border border-slate-200 p-2">
                    <option value="">Semua bulan</option>
                    @foreach($months as $number => $month)
                        <option value="{{ $number }}" @selected(request('bulan') == $number)>{{ $month }}</option>
                    @endforeach
                </select>
                <input aria-label="Tahun" class="w-24 rounded-lg border border-slate-200 p-2" type="number" min="2000" max="9999" placeholder="Tahun" name="tahun" value="{{ request('tahun') }}">
                <button class="rounded-lg bg-school-navy px-3 py-2 text-white">Terapkan</button>
                <a href="{{ route(auth()->user()->role->value.'.presensi.index') }}">Reset</a>
            </form>
        </div>
        <div class="my-4 overflow-x-auto">
            <table class="w-full whitespace-nowrap text-left text-sm">
                <thead class="bg-slate-50 text-slate-600"><tr>
                    @foreach(['Periode','Kehadiran','Hadir','Izin','Sakit','Alfa','Status','Aksi'] as $label)
                        <th class="p-3">{{ $label }}</th>
                    @endforeach
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($history as $record)
                        <tr>
                            <td class="p-3 font-semibold">{{ $months[$record->periode_bulan] }} {{ $record->tahun }}</td>
                            <td class="p-3">{{ $record->persentase_kehadiran !== null ? $record->persentase_kehadiran.'%' : '—' }}</td>
                            @foreach(['hadir','izin','sakit','alpha'] as $key)
                                <td class="p-3">{{ $record->$key }}</td>
                            @endforeach
                            <td class="p-3 text-emerald-700">Terkirim</td>
                            <td class="space-x-3 p-3 font-semibold text-school-crimson">
                                <a href="{{ route(auth()->user()->role->value.'.presensi.show',$record) }}">Detail</a>
                                @if($record->file_pdf)
                                    <a target="_blank" rel="noopener" href="{{ route(auth()->user()->role->value.'.presensi.pdf',$record) }}">PDF ↗</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="p-8 text-center text-slate-500">Belum ada presensi untuk periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $history->links() }}
    </section>
</div>
<script>
    const attendanceForm = document.getElementById('upload');
    attendanceForm.elements.pdf.addEventListener('change', event => {
        const file = event.target.files[0];
        document.getElementById('filename').textContent = file
            ? file.name + ' · ' + (file.size / 1048576).toFixed(2) + ' MB'
            : 'Pilih atau tarik PDF ke sini';
    });
    attendanceForm.addEventListener('submit', () => {
        const button = attendanceForm.querySelector('button');
        button.disabled = true;
        button.textContent = 'Membaca PDF…';
    });
    window.addEventListener('pageshow', () => {
        const button = attendanceForm.querySelector('button');
        button.disabled = false;
        button.textContent = 'Proses PDF';
    });
</script>
@endsection
