@extends('layouts.auth')
@section('title', 'Masuk')
@section('subtitle', 'Gunakan akun sekolah Anda untuk melanjutkan.')
@section('content')
    <form method="POST" action="{{ route('login.store') }}" data-login-form>
        @csrf
        @include('auth.field', ['field' => 'email', 'label' => 'Email', 'autocomplete' => 'username'])
        @include('auth.field', ['field' => 'password', 'label' => 'Kata sandi', 'autocomplete' => 'current-password'])
        <div class="if-row if-options">
            <label><input name="remember" type="checkbox" value="1" @checked(old('remember'))> Ingat saya</label>
            <a href="{{ route('password.request') }}">Lupa kata sandi?</a>
        </div>
        <button type="submit" class="if-btn" data-submit-button>
            @include('layouts.icon', ['icon' => 'login']) <span data-submit-text>Masuk</span>
        </button>
    </form>
@endsection
