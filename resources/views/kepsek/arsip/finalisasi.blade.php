@extends('layouts.app')
@section('title','Konfirmasi Finalisasi')
@section('content')
<dialog id="confirmation" aria-labelledby="final-title" open class="if-panel if-dialog if-pad if-final">
    <h2 id="final-title">{{ $final?'Revisi arsip V'.$final->versi:'Finalisasi semester' }}</h2>
    <p>{{ $scope['tahun_ajaran'] }} · {{ $scope['semester'] }} · {{ $groups->sum() }} dokumen</p>
    @if($ongoing)<p class="if-warning">Semester masih berjalan. Data berikutnya hanya masuk ke arsip melalui revisi.</p>@endif
    @if(!$supelStats)
        <p class="if-note">Belum ada jadwal supervisi untuk semester ini. Finalisasi dapat dilanjutkan tanpa dokumen Hasil Supel.</p>
    @elseif($supelStats['Selesai'] < $supelStats['Total guru'])
        <div role="status" class="if-warning">
            <h3>Supervisi belum lengkap</h3>
            <p>Dari {{ $supelStats['Total guru'] }} guru, {{ $supelStats['Selesai'] }} selesai, {{ $supelStats['Dalam Proses'] }} dalam proses, dan {{ $supelStats['Belum Dimulai'] }} belum memulai supervisi.</p>
            <p>Finalisasi tetap dapat dilanjutkan. Rekap mencakup semua status. Hanya jadwal yang selesai 3/3 yang memiliki PDF individual.</p>
        </div>
    @endif
    <dl class="if-facts">
        @foreach(\App\Models\Arsip::CATEGORIES as $key=>$label)
            <div><dt>{{ $label }}</dt><dd>{{ $groups->get($key,0) }} dokumen</dd></div>
        @endforeach
    </dl>
    @if($groups->count()<6)<p class="if-warning">Beberapa kategori belum memiliki dokumen. Pastikan data semester sudah sesuai.</p>@endif
    @foreach($changes as $label=>$entries)
        @if(count($entries))
            <details class="if-fold">
                <summary>{{ $label }} ({{ count($entries) }})</summary>
                @foreach($entries as $meta)
                    <p class="if-record">{{ $meta['nama_dokumen'] }} · {{ strtoupper($meta['format']) }} {{ $meta['nama_pegawai'] }}</p>
                @endforeach
            </details>
        @endif
    @endforeach
    @if($warnings)
        <p class="if-error">Perbaiki sumber berikut agar salinan final lengkap.</p>
        @foreach($warnings as $warning)<p class="if-error">{{ $warning }}</p>@endforeach
    @elseif(!$ready)
        <p class="if-note">{{ $groups->sum()?'Tidak ada perubahan dari versi final terakhir.':'Belum ada dokumen yang dapat difinalisasi.' }}</p>
    @endif
    <form method="post" action="{{ route('kepsek.arsip.store') }}" id="final-form">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @if($ready)
            <label class="if-field">Catatan (opsional)<textarea name="catatan" rows="3" maxlength="2000"></textarea></label>
            <label class="if-consent"><input type="checkbox" required name="setuju" value="1"> Saya sudah memeriksa daftar ini dan menyetujui penyimpanan permanen. Versi sebelumnya tetap tersedia.</label>
        @endif
        <div id="processing" hidden role="status">
            <progress aria-label="Progres finalisasi" class="if-track" max="{{ $groups->sum() }}"></progress>
            <p>Menyiapkan salinan…</p>
        </div>
        <div class="if-actions">
            <a id="back" class="if-btn if-secondary" href="{{ route('kepsek.arsip.semester',$scope) }}">Kembali</a>
            @if($ready)
                <button type="button" hidden id="stop" class="if-btn if-secondary">Batalkan proses</button>
                <button type="submit" class="if-btn">{{ $final?'Simpan revisi':'Finalisasi sekarang' }}</button>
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
        if (form.getAttribute('aria-busy') === 'true') return;
        form.setAttribute('aria-busy', 'true');
        back.hidden = form.querySelector('[type=submit]').disabled = true;
        box.hidden = stop.hidden = false;
        stop.focus();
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
