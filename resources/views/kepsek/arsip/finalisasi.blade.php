@extends('layouts.app')
@section('title','Konfirmasi Finalisasi')
@section('content')
<dialog id="confirmation" open class="m-auto max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white p-5 text-slate-800 backdrop:bg-slate-900/50 sm:p-7">
    <h2 class="text-xl font-bold text-school-navy">{{ $final?'Revisi arsip V'.$final->versi:'Finalisasi semester' }}</h2>
    <p class="mt-1 text-sm text-slate-600">{{ $scope['tahun_ajaran'] }} · {{ $scope['semester'] }} · {{ $groups->sum() }} dokumen</p>
    @if($ongoing)<p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Semester masih berjalan. Data berikutnya hanya masuk ke arsip melalui revisi.</p>@endif
    @if(!$supelStats)
        <p class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Belum ada jadwal supervisi untuk semester ini. Finalisasi dapat dilanjutkan tanpa dokumen Hasil Supel.</p>
    @elseif($supelStats['Selesai'] < $supelStats['Total guru'])
        <div role="status" class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <h3 class="font-semibold">Supervisi belum lengkap</h3>
            <p class="mt-1">Dari {{ $supelStats['Total guru'] }} guru, {{ $supelStats['Selesai'] }} selesai, {{ $supelStats['Dalam Proses'] }} dalam proses, dan {{ $supelStats['Belum Dimulai'] }} belum memulai supervisi.</p>
            <p class="mt-1">Finalisasi tetap dapat dilanjutkan. Rekap mencakup semua status. Hanya jadwal yang selesai 3/3 yang memiliki PDF individual.</p>
        </div>
    @endif
    <dl class="my-4 divide-y divide-slate-100 text-sm">
        @foreach(\App\Models\Arsip::CATEGORIES as $key=>$label)
            <div class="flex justify-between py-2"><dt>{{ $label }}</dt><dd>{{ $groups->get($key,0) }} dokumen</dd></div>
        @endforeach
    </dl>
    @if($groups->count()<6)<p class="mb-3 text-sm text-amber-900">Beberapa kategori belum memiliki dokumen. Pastikan data semester sudah sesuai.</p>@endif
    @foreach($changes as $label=>$entries)
        @if(count($entries))
            <details class="mb-2 rounded-lg bg-slate-50 p-3 text-sm">
                <summary class="cursor-pointer font-semibold">{{ $label }} ({{ count($entries) }})</summary>
                @foreach($entries as $meta)
                    <p class="mt-2 break-words">{{ $meta['nama_dokumen'] }} · {{ strtoupper($meta['format']) }} {{ $meta['nama_pegawai'] }}</p>
                @endforeach
            </details>
        @endif
    @endforeach
    @if($warnings)
        <p class="mt-4 font-semibold text-red-800">Perbaiki sumber berikut agar salinan final lengkap.</p>
        @foreach($warnings as $warning)<p class="mt-1 text-sm text-red-800">{{ $warning }}</p>@endforeach
    @elseif(!$ready)
        <p class="my-4 text-sm">{{ $groups->sum()?'Tidak ada perubahan dari versi final terakhir.':'Belum ada dokumen yang dapat difinalisasi.' }}</p>
    @endif
    <form method="post" action="{{ route('kepsek.arsip.store') }}" id="final-form" class="mt-4 space-y-4 text-sm">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @if($ready)
            <label class="block">Catatan (opsional)<textarea name="catatan" maxlength="2000" class="mt-1 block w-full rounded-lg border border-slate-200 p-2"></textarea></label>
            <label class="block"><input type="checkbox" required name="setuju" value="1"> Saya sudah memeriksa daftar ini dan menyetujui penyimpanan permanen. Versi sebelumnya tetap tersedia.</label>
        @endif
        <div id="processing" hidden role="status">
            <progress class="w-full accent-emerald-600" max="{{ $groups->sum() }}"></progress>
            <p>Menyiapkan salinan…</p>
        </div>
        <div class="flex flex-wrap justify-end gap-3">
            <a id="back" class="p-2" href="{{ route('kepsek.arsip.semester',$scope) }}">Kembali</a>
            @if($ready)
                <button type="button" hidden id="stop" class="p-2 text-school-crimson">Batalkan proses</button>
                <button type="submit" class="rounded-lg bg-school-navy px-4 py-2 font-semibold text-white disabled:opacity-50">{{ $final?'Simpan revisi':'Finalisasi sekarang' }}</button>
            @endif
        </div>
    </form>
</dialog>
<script>
    const dialog = document.getElementById('confirmation');
    const form = document.getElementById('final-form');
    const back = document.getElementById('back');
    dialog.close();
    dialog.showModal();
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        if (!back.hidden) location.assign(back.href);
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const box = document.getElementById('processing');
        const stop = document.getElementById('stop');
        const label = box.querySelector('p');
        const progress = box.querySelector('progress');
        const payload = new FormData(form);
        back.hidden = form.querySelector('[type=submit]').disabled = true;
        box.hidden = stop.hidden = false;
        const poll = setInterval(async () => {
            try {
                const response = await fetch(@js(route('kepsek.arsip.progress',$token)), {cache:'no-store'});
                if (!response.ok || stop.disabled) return;
                const data = await response.json();
                progress.value = data.done;
                label.textContent = 'Diproses ' + data.done + ' dari ' + data.total + ' dokumen';
                if (data.done >= data.total) stop.hidden = true;
            } catch {}
        },1500);
        stop.onclick = async () => {
            stop.disabled = true;
            try {
                const response=await fetch(@js(route('kepsek.arsip.cancel',$token)),{method:'POST',body:payload});
                if(!response.ok) throw Error();
                label.textContent='Membatalkan setelah berkas saat ini selesai…';
            } catch { stop.disabled=false; label.textContent='Permintaan batal gagal. Coba lagi.'; }
        };
        try {
            const response=await fetch(form.action,{method:'POST',body:payload,redirect:'manual'});
            if(response.type!=='opaqueredirect' && !response.ok) throw Error();
            location.assign(back.href);
        } catch {
            label.textContent='Periksa riwayat semester sebelum mencoba lagi. Koneksi ke server terputus.';
            back.hidden=false;
            stop.hidden=true;
        } finally {clearInterval(poll);}
    });
</script>
@endsection
