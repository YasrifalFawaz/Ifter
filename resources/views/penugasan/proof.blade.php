@php
    $external = preg_match('~^https?://~i', $assignment->bukti_url);
    $extension = strtolower(pathinfo(parse_url($assignment->bukti_url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
@endphp
@if(in_array($extension, ['jpg', 'jpeg', 'png'], true))
    @include('layouts.image-preview', [
        'proofId' => 'pratinjau-bukti-'.$assignment->id,
        'heading' => 'Bukti penugasan',
        'description' => 'Bukti pelaksanaan '.$assignment->deskripsi,
        'previewUrl' => $external ? $assignment->bukti_url : $proofUrl.'?v='.md5($assignment->bukti_url),
        'proofUrl' => $external ? $assignment->bukti_url : $proofUrl,
        'filename' => 'bukti-penugasan-'.$assignment->id.'.'.$extension,
    ])
@elseif($principalView)
    <a class="if-btn if-soft" target="_blank" rel="noopener" href="{{ $proofUrl }}">Lihat bukti</a>
@else
    <a class="if-btn if-soft" href="{{ $proofUrl }}">
        @include('layouts.icon', ['icon' => 'download']) Unduh bukti
    </a>
@endif
