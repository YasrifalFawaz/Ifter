<form method="POST" action="{{ $url }}" data-confirm-delete="{{ $subject }}">
    @csrf
    @method('DELETE')
    <button type="submit" class="if-btn if-remove" aria-label="Hapus {{ $subject }}">
        @include('layouts.icon', ['icon' => 'trash']) Hapus
    </button>
</form>
