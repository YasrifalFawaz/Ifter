@php
    $scope = 'jadwal-'.($schedule?->id ?? 'baru');
    $locked = $schedule && ($schedule->penilaian || $schedule->tahapan->isNotEmpty());
@endphp
<dialog class="if-panel if-dialog if-pad" id="{{ $scope }}" aria-labelledby="{{ $scope }}-title">
    <form method="POST" action="{{ $schedule ? route('jadwal-supervisi.update', $schedule) : route('jadwal-supervisi.store') }}" data-save>
        @csrf
        @if($schedule)
            @method('PUT')
        @endif
        <input type="hidden" name="_scope" value="{{ $scope }}">
        <h2 id="{{ $scope }}-title">{{ $schedule ? 'Ubah' : 'Tambah' }} jadwal supervisi</h2>
        @if($locked)
            <p>Guru · <strong>{{ $schedule->guru->name }}</strong></p>
            <small>Guru tidak dapat diganti karena supervisi sudah dimulai.</small>
            <input type="hidden" name="guru_id" value="{{ $schedule->guru_id }}">
        @else
            @include('layouts.control', ['control' => ['scope' => $scope, 'name' => 'guru_id', 'label' => 'Guru', 'type' => 'select', 'value' => $schedule?->guru_id, 'options' => $teacherOptions]])
        @endif
        @include('layouts.control', ['control' => ['scope' => $scope, 'name' => 'kelas', 'label' => 'Kelas', 'value' => $schedule?->kelas, 'max' => 32]])
        <div class="if-pair">
            @include('layouts.control', ['control' => ['scope' => $scope, 'name' => 'semester', 'label' => 'Semester', 'type' => 'select', 'value' => $schedule?->semester, 'options' => array_combine($semesters, $semesters)]])
            @include('layouts.control', ['control' => ['scope' => $scope, 'name' => 'tahun_ajaran', 'label' => 'Tahun ajaran', 'value' => $schedule?->tahun_ajaran ?? now()->year.'/'.(now()->year + 1), 'max' => 20]])
        </div>
        <fieldset class="mt-5 min-w-0">
            <legend class="font-semibold">Tanggal dan jam setiap tahap</legend>
            <small>Pilih tiga tanggal yang berbeda.</small>
            @foreach(\App\Support\SupelInstruments::COUNTS as $key => $count)
                @include('layouts.control', ['control' => ['scope' => $scope, 'name' => 'tanggal_'.$key, 'label' => ucfirst($key), 'type' => 'datetime-local', 'value' => $schedule?->tanggalTahap($key)?->format('Y-m-d\TH:i')]])
            @endforeach
        </fieldset>
        <div class="if-actions">
            <button type="button" class="if-btn if-secondary" data-close-dialog>Batal</button>
            <button class="if-btn" type="submit">@include('layouts.icon', ['icon' => 'save']) Simpan Jadwal</button>
        </div>
    </form>
</dialog>
