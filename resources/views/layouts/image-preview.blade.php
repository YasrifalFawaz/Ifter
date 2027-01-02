<button type="button" class="if-btn if-soft" data-open-dialog="{{ $proofId }}">
    @include('layouts.icon', ['icon' => 'eye']) {{ $previewLabel ?? 'Lihat bukti' }}
</button>
<dialog id="{{ $proofId }}" class="if-panel if-dialog if-pad if-proof-dialog" aria-labelledby="{{ $proofId }}-title">
    <div class="if-row">
        <h2 id="{{ $proofId }}-title">{{ $heading }}</h2>
        <button type="button" class="if-btn if-ghost" data-close-dialog aria-label="Tutup pratinjau" autofocus>
            @include('layouts.icon', ['icon' => 'close'])
        </button>
    </div>
    <img class="if-proof" loading="lazy" referrerpolicy="no-referrer"
        src="{{ $previewUrl }}"
        alt="{{ $description }}">
    <div class="if-actions">
        <a class="if-btn" href="{{ $proofUrl }}" download="{{ $filename }}">
            @include('layouts.icon', ['icon' => 'download']) {{ $downloadLabel ?? 'Unduh bukti' }}
        </a>
    </div>
</dialog>
