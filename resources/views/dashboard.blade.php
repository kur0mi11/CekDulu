@extends('layouts.app')

@section('title', 'Dashboard - CekDulu')

@section('content')
<div class="mb-4">
    <h1 class="page-title mb-0">Halo, {{ Auth::user()->name }}</h1>
    @if($role !== 'User')
        <p class="text-muted mt-1 mb-0">Anda masuk sebagai {{ $role }}.</p>
    @endif
</div>

@if($role === 'User')
    @include('dashboard.user')
@elseif($role === 'Verifier')
    @include('dashboard.verifier')
@elseif($role === 'Admin')
    @include('dashboard.admin')
@endif
@endsection
