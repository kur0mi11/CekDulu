@extends('layouts.app')

@php
    $editingProfile = $editingProfile ?? false;
    $editing = $account->exists;
    $isSelf = $editing && $account->is(auth()->user());
    $title = $editingProfile ? 'Edit Profil' : ($editing ? 'Edit Akun' : 'Tambah Akun');
    $action = match (true) {
        $editingProfile => route('profile.update'),
        $editing => route('admin.users.update', $account),
        default => route('admin.users.store'),
    };
@endphp

@section('title', $title . ' - CekDulu')

@section('content')
<div class="row justify-content-center mb-5">
    <div class="col-lg-7">
        <h3 class="fw-bold mb-3">{{ $title }}</h3>

        <div class="card shadow-sm">
            <div class="card-body p-4">
                <form action="{{ $action }}" method="POST" autocomplete="off">
                    @csrf
                    @if($editing)
                        @method('PATCH')
                    @endif

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nama <span class="text-danger">*</span></label>
                        <input type="text" id="name" name="name" value="{{ old('name', $account->name) }}"
                               class="form-control @error('name') is-invalid @enderror" maxlength="255" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                        <input type="email" id="email" name="email" value="{{ old('email', $account->email) }}"
                               class="form-control @error('email') is-invalid @enderror" maxlength="255" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @if($editingProfile && $account->role->name === 'Verifier')
                        <div class="mb-3">
                            <label for="role_id" class="form-label fw-semibold">Role</label>
                            <input type="text" id="role_id" class="form-control" value="{{ $account->role->name }}" readonly>
                        </div>
                    @elseif(!$editingProfile)
                        <div class="mb-3">
                            <label for="role_id" class="form-label fw-semibold">Role <span class="text-danger">*</span></label>
                            @if($isSelf)
                                {{-- Select yang disabled tidak ikut terkirim, jadi nilainya dikirim lewat input hidden. --}}
                                <input type="hidden" name="role_id" value="{{ $account->role_id }}">
                                <select id="role_id" class="form-select" disabled>
                                    @foreach($roles as $roleOption)
                                        <option value="{{ $roleOption->id }}" @selected((int) $roleOption->id === (int) $account->role_id)>{{ $roleOption->name }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">Role akun Anda sendiri tidak dapat diubah.</div>
                            @else
                                <select id="role_id" name="role_id" class="form-select @error('role_id') is-invalid @enderror" required>
                                    <option value="" disabled @selected(! old('role_id', $account->role_id))>Pilih role</option>
                                    @foreach($roles as $roleOption)
                                        <option value="{{ $roleOption->id }}" @selected((int) old('role_id', $account->role_id) === (int) $roleOption->id)>{{ $roleOption->name }}</option>
                                    @endforeach
                                </select>
                                @unless($editing)
                                    <div class="form-text">Pelapor mendaftar sendiri, jadi akun baru hanya dibuat sebagai Verifier atau Admin.</div>
                                @endunless
                            @endif
                            @error('role_id')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    @if($editingProfile)
                        <div class="mb-3">
                            <label for="current_password" class="form-label fw-semibold">Kata Sandi Saat Ini</label>
                            <input type="password" id="current_password" name="current_password" autocomplete="current-password"
                                   class="form-control @error('current_password') is-invalid @enderror" aria-describedby="current-password-hint">
                            <div class="form-text" id="current-password-hint">Wajib diisi jika Anda mengubah email atau kata sandi.</div>
                            @error('current_password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">
                            {{ $editing ? 'Kata Sandi Baru' : 'Kata Sandi' }}
                            @unless($editing)
                                <span class="text-danger">*</span>
                            @endunless
                        </label>
                        <input type="password" id="password" name="password" autocomplete="new-password"
                               class="form-control @error('password') is-invalid @enderror" @required(! $editing)>
                        <div class="form-text">{{ $editing ? 'Kosongkan jika tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter.' }}</div>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Kata Sandi</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password"
                               class="form-control" @required(! $editing)>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route($editingProfile ? 'profile.show' : 'admin.users.index') }}" class="btn btn-outline-secondary">Batal</a>
                        <button type="submit" class="btn btn-primary">{{ $editingProfile ? 'Simpan Profil' : 'Simpan Akun' }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
