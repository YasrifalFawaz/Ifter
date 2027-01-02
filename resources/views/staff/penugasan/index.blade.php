@extends('layouts.app')
@section('title', 'Penugasan')
@section('subtitle', 'Unggah bukti pelaksanaan dan periksa umpan balik kepala sekolah.')
@section('content')
    @include('penugasan.list', ['routePrefix' => 'staff.penugasan'])
@endsection
