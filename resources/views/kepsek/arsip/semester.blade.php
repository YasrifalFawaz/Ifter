@extends('layouts.app')
@section('title','Arsip Semester')
@section('content')
@php
    $categories=\App\Models\Arsip::CATEGORIES;
    $params=$scope+($final?['versi'=>$final->versi]:[]);
    $current=!$final||$final->is($history->first());
@endphp
<div class="if-reports">
    <nav aria-label="Navigasi arsip" class="if-actions">
        <a class="if-btn if-soft" href="{{ route('kepsek.arsip.index') }}">
            @include('layouts.icon', ['icon' => 'back']) Daftar arsip
        </a>
        <a class="if-btn if-ghost" href="{{ route('kepsek.arsip.semester',$params) }}">{{ $scope['tahun_ajaran'] }} · {{ $scope['semester'] }}</a>
        @if($category) / {{ $categories[$category] }} @endif
    </nav>
    @if(session('status'))<p role="status" class="if-notice">{{ session('status') }}</p>@endif
    @if($errors->any())<p role="alert" class="if-error">{{ $errors->first() }}</p>@endif
    <section class="if-row if-panel if-pad">
        <div>
            <p class="if-state">{{ $final?'Final · V'.$final->versi:'Aktif' }} · {{ $total }} dokumen</p>
            <h2 class="mt-2">Semester {{ $scope['semester'] }} {{ $scope['tahun_ajaran'] }}</h2>
            @if($final)
                <p>{{ $final->nama_pengarsip }} · {{ $final->created_at->format('d/m/Y H:i') }} · {{ \Illuminate\Support\Number::fileSize($final->total_ukuran) }}</p>
            @endif
        </div>
        <div class="if-actions">
            @if($total)<a class="if-btn if-secondary" href="{{ route('kepsek.arsip.zip',$params) }}">@include('layouts.icon', ['icon' => 'download']) Unduh ZIP semester</a>@endif
            @if($current && (!$final || $changed))
                <a class="if-btn" href="{{ route('kepsek.arsip.prepare',$scope) }}">{{ $final?'Lihat perubahan dan revisi':'Finalisasi semester' }}</a>
            @endif
        </div>
    </section>
    @if($changed)
        <p class="if-warning">Data sumber berubah sejak finalisasi terakhir. Daftar ini tetap menampilkan salinan final.</p>
    @endif
    @foreach($warnings as $warning)<p class="if-warning">{{ $warning }}</p>@endforeach
    @if($final)
        <details class="if-panel if-fold">
            <summary>Riwayat finalisasi ({{ $history->count() }})</summary>
            @foreach($history as $entry)
                <div class="if-record if-row">
                    <div>
                        <a class="if-btn if-ghost" href="{{ route('kepsek.arsip.semester',$scope+['versi'=>$entry->versi]) }}">V{{ $entry->versi }} · {{ $entry->created_at->format('d/m/Y H:i') }}</a>
                        <p>{{ $entry->nama_pengarsip }} · {{ $entry->jumlah_dokumen }} dokumen</p>
                        <p>{{ $entry->catatan }}</p>
                    </div>
                    <a class="if-btn if-secondary" href="{{ route('kepsek.arsip.zip',$scope+['versi'=>$entry->versi]) }}">@include('layouts.icon', ['icon' => 'download']) Unduh ZIP V{{ $entry->versi }}</a>
                </div>
            @endforeach
        </details>
    @endif
    <div class="if-categories">
        @foreach($categories as $key=>$label)
            <section class="if-panel {{ $category === $key ? 'is-current' : '' }}">
                <a @if($category === $key) aria-current="page" @endif class="if-btn if-ghost" href="{{ route('kepsek.arsip.semester',$params+['kategori'=>$key]) }}#dokumen">{{ $label }} @include('layouts.icon', ['icon' => 'right'])</a>
                <div class="if-row">
                    <span>{{ $groups->get($key,0) }} dokumen</span>
                    @if($groups->get($key))<a class="if-btn if-soft" href="{{ route('kepsek.arsip.zip',$params+['kategori'=>$key]) }}">@include('layouts.icon', ['icon' => 'download']) Unduh ZIP</a>@endif
                </div>
            </section>
        @endforeach
    </div>
    <section id="dokumen" class="if-panel">
        <h3 class="if-pad">{{ $categories[$category]??'Semua dokumen' }} ({{ $rows->total() }})</h3>
        @if($category === 'supel' && !$final)
            <p class="if-caption">Rekap PDF dan Excel mencakup semua status. PDF individual tersedia untuk setiap jadwal yang selesai 3/3.</p>
        @endif
        <form action="{{ route('kepsek.arsip.semester') }}#dokumen" class="if-filters">
            @foreach($params as $key=>$value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
            <label>Dokumen atau pegawai<input type="search" name="cari" placeholder="Cari nama" value="{{ request('cari') }}"></label>
            @foreach(['kategori'=>['Semua kategori',$categories],'bulan'=>['Semua bulan',\App\Support\PresensiPdf::MONTHS],'format'=>['Semua format',$formats->mapWithKeys(fn($format)=>[$format=>strtoupper($format)])]] as $key=>[$label,$options])
                <label>{{ ucfirst($key) }}<select name="{{ $key }}">
                    <option value="">{{ $label }}</option>
                    @foreach($options as $value=>$option)<option value="{{ $value }}" @selected(request($key)==$value)>{{ $option }}</option>@endforeach
                </select></label>
            @endforeach
            <button class="if-btn if-soft">Cari</button>
            <a class="if-btn if-ghost" href="{{ route('kepsek.arsip.semester',$params) }}#dokumen">Atur ulang</a>
        </form>
        <div>
            <table class="if-table">
                <thead><tr>
                    @foreach(['Dokumen','Kategori','Pegawai','Format','Aksi'] as $label)<th>{{ $label }}</th>@endforeach
                </tr></thead>
                <tbody>
                    @forelse($rows as $doc)
                        @php($meta=$doc->metadata)
                        <tr>
                            <td>{{ $meta['nama_dokumen'] }}</td>
                            <td data-label="Kategori">{{ $meta['sumber'] }}</td>
                            <td data-label="Pegawai">{{ $meta['nama_pegawai']??'—' }}</td>
                            <td data-label="Format">{{ strtoupper($doc->format) }}</td>
                            <td class="if-doc-actions">
                                @if(in_array($doc->format, ['jpg', 'jpeg', 'png'], true))
                                    @php($fileParams = ['key' => $doc->arsip_id, 'kategori' => $meta['kategori']] + $scope)
                                    @include('layouts.image-preview', [
                                        'proofId' => 'arsip-gambar-'.$loop->iteration,
                                        'heading' => $meta['nama_dokumen'],
                                        'description' => $meta['nama_dokumen'].' · '.($meta['nama_pegawai'] ?? $scope['tahun_ajaran']),
                                        'previewUrl' => $final ? route('kepsek.arsip.file', [$doc, 'lihat']) : route('kepsek.arsip.active-file', ['action' => 'lihat'] + $fileParams),
                                        'proofUrl' => $final ? route('kepsek.arsip.file', [$doc, 'unduh']) : route('kepsek.arsip.active-file', ['action' => 'unduh'] + $fileParams),
                                        'filename' => $meta['nama_dokumen'].'.'.$doc->format,
                                    ])
                                @else
                                    @foreach($doc->format==='pdf'?['lihat'=>'Lihat','unduh'=>'Unduh']:['unduh'=>'Unduh'] as $action=>$label)
                                        <a class="if-btn {{ $action === 'lihat' ? 'if-ghost' : 'if-soft' }}" href="{{ $final?route('kepsek.arsip.file',[$doc,$action]):route('kepsek.arsip.active-file',['key'=>$doc->arsip_id,'action'=>$action,'kategori'=>$meta['kategori']]+$scope) }}" @if($action==='lihat') target="_blank" rel="noopener" @endif>@include('layouts.icon', ['icon' => $action === 'lihat' ? 'eye' : 'download']) {{ $label }}</a>
                                    @endforeach
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Tidak ada dokumen untuk pilihan ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($rows->hasPages())<div class="if-pad">{{ $rows->fragment('dokumen')->links() }}</div>@endif
    </section>
</div>
@endsection
