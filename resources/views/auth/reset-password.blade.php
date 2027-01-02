@extends('layouts.auth')
@section('title', 'Atur ulang kata sandi')
@section('subtitle', 'Gunakan minimal 8 karakter untuk kata sandi baru.')
@section('content')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @include('auth.field', ['field' => 'email', 'label' => 'Email', 'autocomplete' => 'username'])
        @include('auth.new-password')
        <button type="submit" class="if-btn">Simpan kata sandi baru</button>
    </form>
@endsection
