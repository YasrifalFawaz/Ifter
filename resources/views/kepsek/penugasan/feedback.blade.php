@php($scope = 'feedback-'.$item->id)
<dialog id="{{ $scope }}" class="if-panel if-dialog if-pad" aria-labelledby="{{ $scope }}-title">
    <form action="{{ route('penugasan.update', $item) }}" method="POST" data-save>
        @csrf
        @method('PUT')
        <input type="hidden" name="_scope" value="{{ $scope }}">
        <h2 id="{{ $scope }}-title">Umpan balik untuk {{ $item->penerima->name }}</h2>
        <p>{{ $item->jenis }} · {{ $item->deskripsi }}</p>
        @if($item->feedback_kepsek === null)
            <p class="if-warning">
                @if(!$item->bukti_url) Penerima belum mengunggah bukti. @endif
                Setelah umpan balik disimpan, penerima tidak dapat mengunggah atau mengganti bukti.
            </p>
        @endif
        @include('layouts.control', ['control' => [
            'scope' => $scope, 'name' => 'feedback_kepsek', 'label' => 'Umpan balik', 'type' => 'textarea', 'value' => $item->feedback_kepsek,
        ]])
        <div class="if-actions">
            <button class="if-btn if-secondary" type="button" data-close-dialog>Batal</button>
            <button class="if-btn" type="submit">Simpan Umpan Balik</button>
        </div>
    </form>
</dialog>
