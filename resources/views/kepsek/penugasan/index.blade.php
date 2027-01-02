@extends('layouts.app')
@section('title', 'Penugasan')
@section('subtitle', $stats['total'].' tugas · '.$stats['menunggu_feedback'].' menunggu umpan balik · '.$stats['selesai_feedback'].' sudah ditanggapi')
@section('action')
    <button class="if-btn" type="button" data-open-dialog="buat-tugas">@include('layouts.icon', ['icon' => 'plus']) Buat Penugasan</button>
@endsection
@section('content')
    @include('layouts.feedback')
    @php($filtered = $selectedPenerimaId !== null || $selectedJenis !== '')
    <section class="if-panel">
        <div class="if-pad">
            <h2>Mandat &amp; Penugasan Pegawai</h2>
            <form class="if-filters" method="GET" action="{{ route('penugasan.index') }}">
                <label>Penerima
                    <select name="penerima_id">
                        <option value="">Semua penerima</option>
                        @foreach($recipients as $recipient)
                            <option value="{{ $recipient->id }}" @selected($selectedPenerimaId === $recipient->id)>{{ $recipient->name }} ({{ $recipient->role->label() }})</option>
                        @endforeach
                    </select>
                </label>
                <label>Jenis tugas
                    <select name="jenis">
                        <option value="">Semua jenis</option>
                        @foreach($jenisOptions as $jenis)
                            <option @selected($selectedJenis === $jenis)>{{ $jenis }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="if-btn if-soft">Terapkan</button>
                @if($filtered)
                    <a class="if-btn if-ghost" href="{{ route('penugasan.index') }}">Atur ulang</a>
                @endif
            </form>
            @if($filtered)<p>{{ $assignments->total() }} hasil sesuai filter</p>@endif
        </div>
        @forelse($assignments as $item)
            <article class="if-record if-task">
                <div>
                    <h3>{{ $item->penerima->name }}</h3>
                    <small>{{ $item->penerima->role->label() }} · {{ $item->jenis }}</small>
                    <p class="whitespace-pre-wrap">{{ $item->deskripsi }}</p>
                    @if($item->feedback_kepsek !== null)
                        <p class="if-note"><strong>Umpan balik</strong> · {{ $item->feedback_kepsek }}</p>
                    @endif
                </div>
                <div>
                    <span class="if-state {{ $item->bukti_url ? 'is-done' : '' }}">{{ $item->bukti_url ? 'Bukti tersedia' : 'Belum ada bukti' }}</span>
                    <div class="if-actions">
                        @if($item->bukti_url)
                            @include('penugasan.proof', [
                                'assignment' => $item,
                                'proofUrl' => str_starts_with($item->bukti_url, 'http') ? $item->bukti_url : route('penugasan.bukti', $item),
                                'principalView' => true,
                            ])
                        @endif
                        <button type="button" class="if-btn if-soft" data-open-dialog="feedback-{{ $item->id }}">
                            {{ $item->feedback_kepsek !== null ? 'Ubah' : 'Beri' }} umpan balik
                        </button>
                        @if($item->bukti_url === null && $item->feedback_kepsek === null)
                            @include('layouts.delete', ['url' => route('penugasan.destroy', $item), 'subject' => 'tugas '.$item->penerima->name.' — '.$item->deskripsi])
                        @endif
                    </div>
                </div>
                @include('kepsek.penugasan.feedback')
            </article>
        @empty
            <p class="if-entry">{{ $filtered ? 'Tidak ada tugas yang cocok. Coba ubah filter.' : 'Belum ada penugasan.' }}</p>
        @endforelse
        @if($assignments->hasPages())<div class="if-pad">{{ $assignments->links() }}</div>@endif
    </section>
    <dialog class="if-panel if-dialog if-pad" id="buat-tugas" aria-labelledby="buat-title">
        <form method="POST" action="{{ route('penugasan.store') }}" data-save>
            @csrf
            <input type="hidden" name="_scope" value="buat-tugas">
            <h2 id="buat-title">Buat penugasan</h2>
            <div class="if-field">
                <label for="penerima">Penerima tugas</label>
                <select name="penerima_id" id="penerima" required @error('penerima_id') aria-invalid="true" aria-describedby="penerima-error" @enderror>
                    <option value="">Pilih guru atau staf</option>
                    @foreach($recipients as $recipient)
                        <option value="{{ $recipient->id }}" data-role="{{ $recipient->role->value }}" @selected(old('penerima_id') == $recipient->id)>
                            {{ $recipient->name }} ({{ $recipient->role->label() }})
                        </option>
                    @endforeach
                </select>
                @error('penerima_id')<p class="if-field-error" id="penerima-error">{{ $message }}</p>@enderror
            </div>
            @include('layouts.control', ['control' => [
                'scope' => 'buat-tugas', 'name' => 'jenis', 'label' => 'Jenis tugas', 'type' => 'select',
                'options' => array_combine($jenisOptions, $jenisOptions),
            ]])
            <p class="if-warning" hidden data-sop-warning role="alert">Tugas Rutin SOP tidak tampil di daftar tugas guru. Periksa kembali penerima dan jenis tugas.</p>
            @include('layouts.control', ['control' => ['scope' => 'buat-tugas', 'name' => 'deskripsi', 'type' => 'textarea', 'label' => 'Deskripsi tugas']])
            <div class="if-actions">
                <button type="button" class="if-btn if-secondary" data-close-dialog>Batal</button>
                <button type="submit" class="if-btn">Simpan Penugasan</button>
            </div>
        </form>
    </dialog>
    @include('layouts.delete-dialog')
@endsection
