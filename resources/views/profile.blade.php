@extends('layouts.app')

@section('title', 'Profil Saya - CekDulu')

@section('content')
<div class="row justify-content-center mb-5">
    <div class="col-lg-7">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <h1 class="page-title mb-0">Profil Saya</h1>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Kembali ke Dashboard</a>
                <a href="{{ route('profile.edit') }}" class="btn btn-primary">Edit Profil</a>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <dl class="profile-details mb-0">
                    <div class="row mx-0 gx-0 pb-3">
                        <dt class="col-sm-4">Nama</dt>
                        <dd class="col-sm-8 text-break mb-0">{{ $account->name }}</dd>
                    </div>

                    <div class="row mx-0 gx-0 py-3">
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8 text-break mb-0">{{ $account->email }}</dd>
                    </div>

                    @if($account->role->name === 'Verifier')
                        <div class="row mx-0 gx-0 py-3">
                            <dt class="col-sm-4">Role</dt>
                            <dd class="col-sm-8 mb-0">
                                <span class="badge text-bg-info">{{ $account->role->name }}</span>
                            </dd>
                        </div>
                    @endif

                    <div class="row mx-0 gx-0 pt-3">
                        <dt class="col-sm-4">Terdaftar</dt>
                        <dd class="col-sm-8 mb-0">
                            @if($account->created_at)
                                <time datetime="{{ $account->created_at->toDateString() }}">{{ $account->created_at->format('d M Y') }}</time>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection
