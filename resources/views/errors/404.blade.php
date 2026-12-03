@extends('errors.layout')

@section('code', '404')
@section('title', 'Halaman Tidak Ditemukan')
@section('message', 'Halaman atau data yang Anda cari tidak tersedia atau telah dipindahkan.')

@section('actions')
    <a href="{{ url('/dashboard') }}" class="btn btn-outline-secondary">Ke Dashboard</a>
@endsection
