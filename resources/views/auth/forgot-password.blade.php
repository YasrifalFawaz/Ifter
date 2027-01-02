@extends('layouts.auth')
@section('title', 'Lupa kata sandi')
@section('subtitle', 'Masukkan email akun sekolah untuk menerima tautan pengaturan ulang kata sandi.')
@section('content')
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        @include('auth.field', ['field' => 'email', 'label' => 'Email', 'autocomplete' => 'email'])
        <button type="submit" class="if-btn">Kirim tautan</button>
    </form>
@endsection
