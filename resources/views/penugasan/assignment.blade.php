@php($scope = 'bukti-'.$assignment->id)
<article class="if-record if-task">
    <div>
        <div class="if-row">
            <h3>{{ $assignment->jenis }}</h3>
            @if($assignment->feedback_kepsek !== null)
                <span class="if-state is-done">Sudah ada umpan balik</span>
            @elseif($assignment->bukti_url)
                <span class="if-state">Menunggu umpan balik</span>
            @else
                <span class="if-state">Belum unggah bukti</span>
            @endif
        </div>
        <small>Pemberi tugas · {{ $assignment->pemberi?->name ?? 'Kepala Sekolah' }}</small>
        <p class="whitespace-pre-wrap">{{ $assignment->deskripsi }}</p>
        @if($assignment->bukti_url)
            <div class="mt-3">
                @include('penugasan.proof', ['proofUrl' => route($routePrefix.'.download-bukti', $assignment), 'principalView' => false])
            </div>
        @endif
    </div>
    @if($assignment->feedback_kepsek !== null)
        <div class="if-note">
            <strong>Umpan balik kepala sekolah</strong>
            <p class="whitespace-pre-wrap">{{ $assignment->feedback_kepsek }}</p>
            <small>Unggahan bukti sudah ditutup.</small>
        </div>
    @else
        <form action="{{ route($routePrefix.'.submit-bukti', $assignment) }}" method="POST" enctype="multipart/form-data" data-save="Mengunggah…">
            @csrf
            <input type="hidden" name="_scope" value="{{ $scope }}">
            @include('layouts.control', ['control' => [
                'scope' => $scope, 'type' => 'file', 'name' => 'file',
                'label' => $assignment->bukti_url ? 'Bukti pengganti' : 'Bukti pelaksanaan',
                'accept' => '.pdf,.jpg,.jpeg,.png,.doc,.docx',
                'help' => 'PDF, JPG, PNG, DOC atau DOCX · Maksimal 5 MB',
            ]])
            <div class="if-actions">
                <button type="submit" class="if-btn">
                    @include('layouts.icon', ['icon' => 'upload']) {{ $assignment->bukti_url ? 'Ganti Bukti' : 'Unggah Bukti' }}
                </button>
            </div>
        </form>
    @endif
</article>
