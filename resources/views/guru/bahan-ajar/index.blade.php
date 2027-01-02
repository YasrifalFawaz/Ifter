@extends('layouts.app')
@section('title', 'Bahan Ajar')
@section('subtitle', 'Berkas yang Anda unggah dapat diperiksa oleh kepala sekolah.')
@section('content')
    @include('layouts.feedback')
    @php($year = now()->year - (now()->month < 7 ? 1 : 0))
    <div class="if-grid if-records">
        <form class="if-panel if-pad if-form" method="POST" action="{{ route('guru.bahan-ajar.store') }}" enctype="multipart/form-data" data-save="Mengunggah…">
            @csrf
            <h2>Unggah bahan ajar</h2>
            @include('layouts.control', ['control' => ['name' => 'judul', 'label' => 'Judul bahan ajar', 'max' => 255]])
            <div class="if-pair">
                @include('layouts.control', ['control' => [
                    'name' => 'semester', 'type' => 'select', 'label' => 'Semester',
                    'options' => ['Ganjil' => 'Ganjil', 'Genap' => 'Genap'], 'value' => now()->month < 7 ? 'Genap' : 'Ganjil',
                ]])
                @include('layouts.control', ['control' => ['name' => 'tahun_ajaran', 'label' => 'Tahun ajaran', 'value' => $year.'/'.($year + 1), 'max' => 20]])
            </div>
            @include('layouts.control', ['control' => [
                'name' => 'file', 'type' => 'file', 'label' => 'Berkas bahan ajar',
                'help' => 'PDF, JPG, JPEG, PNG, DOC, DOCX, PPT atau PPTX · Maksimal 5 MB', 'accept' => '.pdf,.jpg,.jpeg,.png,.doc,.docx,.ppt,.pptx',
            ]])
            <div class="if-actions">
                <button class="if-btn" type="submit">@include('layouts.icon', ['icon' => 'upload']) Unggah Bahan Ajar</button>
            </div>
        </form>
        <section class="if-panel">
            <div class="if-row if-pad"><h2>Riwayat unggahan</h2><span>{{ $materials->count() }} berkas</span></div>
            <div class="if-history">
                @forelse($materials as $material)
                    <article class="if-record">
                        <h3>{{ $material->judul }}</h3>
                        <small>{{ $material->tahun_ajaran }} · Semester {{ $material->semester }}</small>
                        @if($material->catatan_supel !== null)
                            <p><strong>Catatan kepala sekolah</strong> · {{ $material->catatan_supel }}</p>
                        @endif
                        <div class="if-actions">
                            @include('guru.bahan-ajar.actions', ['downloadUrl' => route('bahan-ajar.download', $material)])
                            @if($material->catatan_supel === null)
                                @include('layouts.delete', ['url' => route('guru.bahan-ajar.destroy', $material), 'subject' => 'bahan ajar “'.$material->judul.'”'])
                            @endif
                        </div>
                    </article>
                @empty
                    <p class="if-entry">Belum ada bahan ajar yang diunggah.</p>
                @endforelse
            </div>
        </section>
    </div>
    @include('layouts.delete-dialog')
@endsection
