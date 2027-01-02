@extends('layouts.app')
@section('title', 'Pengaturan')
@section('content')
    <div class="if-grid if-settings">
        <section class="if-panel if-pad">
            <h2>Profil pengguna</h2>
            <dl>
                <dt>Nama</dt><dd>{{ $user->name }}</dd>
                <dt>Email</dt><dd>{{ $user->email }}</dd>
                <dt>Peran</dt><dd>{{ $user->role->label() }}</dd>
            </dl>
        </section>
        <section class="if-panel if-pad">
            <h2>Ubah kata sandi</h2>
            <p>Gunakan minimal 8 karakter untuk kata sandi baru.</p>
            @include('layouts.messages')
            <form method="POST" action="{{ route('settings.password') }}">
                @csrf
                @method('PUT')
                @include('auth.field', ['field' => 'current_password', 'label' => 'Kata sandi saat ini', 'autocomplete' => 'current-password'])
                @include('auth.new-password')
                <button type="submit" class="if-btn">@include('layouts.icon', ['icon' => 'save']) Simpan kata sandi</button>
            </form>
        </section>
    </div>
@endsection
