@php
    $external = preg_match('~^https?://~i', $material->file_url);
    $extension = strtolower(pathinfo(parse_url($material->file_url, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
    $previewUrl = $external ? $material->file_url : route('bahan-ajar.preview', $material);
    $downloadUrl = $external ? $material->file_url : $downloadUrl;
@endphp
@if(in_array($extension, ['jpg', 'jpeg', 'png'], true))
    @include('layouts.image-preview', [
        'proofId' => 'materi-'.$material->id,
        'heading' => $material->judul,
        'description' => $material->judul,
        'previewUrl' => $previewUrl,
        'proofUrl' => $downloadUrl,
        'filename' => 'bahan-ajar-'.$material->id.'.'.$extension,
        'previewLabel' => 'Lihat gambar',
        'downloadLabel' => 'Unduh gambar',
    ])
@elseif($external && !in_array($extension, ['pdf', 'doc', 'docx', 'ppt', 'pptx'], true))
    <a class="if-btn if-soft" href="{{ $material->file_url }}" target="_blank" rel="noopener noreferrer">
        Buka tautan @include('layouts.icon', ['icon' => 'right'])
    </a>
@else
    @if($extension === 'pdf')
        <a class="if-btn if-soft" href="{{ $previewUrl }}" target="_blank" rel="noopener noreferrer" aria-label="Lihat PDF {{ $material->judul }} di tab baru">
            @include('layouts.icon', ['icon' => 'eye']) Lihat PDF ↗
        </a>
    @endif
    <a class="if-btn {{ $extension === 'pdf' ? 'if-secondary' : 'if-soft' }}" href="{{ $downloadUrl }}" download aria-label="Unduh {{ $material->judul }}">
        @include('layouts.icon', ['icon' => 'download']) Unduh
    </a>
@endif
