@extends('layouts.app')
@section('title', 'Data Pegawai')
@section('subtitle', 'Manajemen Akun · '.$stats['total'].' pegawai')
@section('action')
    <button type="button" class="if-btn" data-open-dialog="pegawai-baru">
        @include('layouts.icon', ['icon' => 'plus']) Tambah Pegawai
    </button>
@endsection
@section('content')
    @include('layouts.feedback')
    @php
        $roleLabels = [];
        foreach ($roles as $role) {
            $roleLabels[$role->value] = $role->label();
        }
        $filtered = $search !== '' || $selectedRole !== '';
    @endphp
    <section class="if-panel">
        <div class="if-pad">
            <div class="if-row">
                <h2>Daftar pegawai</h2>
                <div class="if-totals">
                    @foreach($roleLabels as $key => $text)
                        <span>{{ $text }} <strong>{{ $stats[$key] }}</strong></span>
                    @endforeach
                </div>
            </div>
            <form class="if-filters" method="GET" action="{{ route('pegawai.index') }}">
                <label>Cari pegawai
                    <input type="search" name="search" placeholder="Nama atau email" value="{{ $search }}">
                </label>
                <label>Peran
                    <select name="role">
                        <option value="">Semua peran</option>
                        @foreach($roleLabels as $key => $text)
                            <option value="{{ $key }}" @selected($selectedRole === $key)>{{ $text }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="if-btn if-soft">Terapkan</button>
                @if($filtered)
                    <a class="if-btn if-ghost" href="{{ route('pegawai.index') }}">Atur ulang</a>
                @endif
            </form>
            @if($filtered)<p>{{ $pegawai->total() }} hasil sesuai filter</p>@endif
        </div>
        <table class="if-table">
            <caption class="sr-only">Akun pegawai sekolah</caption>
            <thead><tr><th>Nama</th><th>Email</th><th>Peran</th><th>Tindakan</th></tr></thead>
            <tbody>
                @forelse($pegawai as $item)
                    <tr>
                        <th scope="row">{{ $item->name }} @if(auth()->user()->is($item))<small>Akun Anda</small>@endif</th>
                        <td data-label="Email">{{ $item->email }}</td>
                        <td data-label="Peran">{{ $item->role->label() }}</td>
                        <td>
                            <div class="if-actions">
                                <button class="if-btn if-soft" type="button" data-open-dialog="pegawai-{{ $item->id }}" aria-label="Ubah {{ $item->name }}">
                                    @include('layouts.icon', ['icon' => 'note']) Ubah
                                </button>
                                @unless(auth()->user()->is($item))
                                    @include('layouts.delete', ['url' => route('pegawai.destroy', $item), 'subject' => 'akun '.$item->name.' ('.$item->email.')'])
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">{{ $filtered ? 'Tidak ada pegawai yang cocok. Coba nama atau peran lain.' : 'Belum ada pegawai.' }}</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($pegawai->hasPages())<div class="if-pad">{{ $pegawai->links() }}</div>@endif
    </section>
    @include('kepsek.pegawai.form', ['employee' => null])
    @foreach($pegawai as $employee)
        @include('kepsek.pegawai.form')
    @endforeach
    @include('layouts.delete-dialog')
@endsection
