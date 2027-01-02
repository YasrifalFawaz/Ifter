@extends('layouts.app')
@section('title', 'Penugasan Tambahan')
@section('subtitle', 'Unggah bukti pelaksanaan dan periksa umpan balik kepala sekolah.')
@section('content')
    @include('penugasan.list', ['routePrefix' => 'guru.penugasan-tambahan'])
@endsection
