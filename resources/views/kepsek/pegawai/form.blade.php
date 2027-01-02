@php($scope = 'pegawai-'.($employee?->id ?? 'baru'))
<dialog class="if-panel if-dialog if-pad" id="{{ $scope }}" aria-labelledby="{{ $scope }}-title">
    <form method="POST" action="{{ $employee ? route('pegawai.update', $employee) : route('pegawai.store') }}" data-save>
        @csrf
        @if($employee)
            @method('PUT')
        @endif
        <input type="hidden" name="_scope" value="{{ $scope }}">
        <h2 id="{{ $scope }}-title">{{ $employee ? 'Ubah pegawai' : 'Tambah pegawai' }}</h2>
        @include('layouts.control', ['control' => ['scope' => $scope, 'name' => 'name', 'label' => 'Nama lengkap', 'value' => $employee?->name, 'max' => 255]])
        @include('layouts.control', ['control' => ['scope' => $scope, 'name' => 'email', 'type' => 'email', 'label' => 'Email', 'value' => $employee?->email, 'max' => 255]])
        @include('layouts.control', ['control' => [
            'scope' => $scope, 'name' => 'role', 'type' => 'select', 'label' => 'Peran',
            'options' => $roleLabels, 'value' => $employee?->role->value ?? 'guru',
        ]])
        @include('layouts.control', ['control' => [
            'scope' => $scope, 'name' => 'password', 'type' => 'password', 'optional' => $employee !== null,
            'label' => $employee ? 'Kata sandi baru (opsional)' : 'Kata sandi',
            'help' => $employee ? 'Kosongkan jika kata sandi tidak berubah.' : 'Gunakan minimal 8 karakter.',
        ]])
        <div class="if-actions">
            <button type="button" class="if-btn if-secondary" data-close-dialog>Batal</button>
            <button type="submit" class="if-btn">{{ $employee ? 'Simpan Perubahan' : 'Simpan Pegawai' }}</button>
        </div>
    </form>
</dialog>
