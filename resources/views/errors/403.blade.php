@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses Ditolak')

@section('message')
    {{ $exception->getMessage() ?: 'Anda tidak memiliki izin untuk mengakses halaman atau tindakan ini.' }}
@endsection

@section('actions')
    <a href="{{ url('/dashboard') }}" class="btn btn-outline-secondary">Ke Dashboard</a>
@endsection
