@extends('layouts.app')

@section('title', 'Akun Pengguna - CekDulu')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="page-title mb-1">Akun Pengguna</h1>
        <p class="text-muted small mb-0">Pelapor mendaftar sendiri. Akun Verifier dan Admin dibuat atau diatur di sini.</p>
    </div>
    <a href="{{ route('admin.users.create') }}" class="btn btn-primary">Tambah Akun</a>
</div>

<div class="card shadow-sm mb-5">
    <div class="card-header bg-white pt-3">
        <form action="{{ route('admin.users.index') }}" method="GET" class="row g-2 mb-1">
            <div class="col-md-6 col-lg-5">
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="Cari nama atau email">
            </div>
            <div class="col-md-4 col-lg-3">
                <select name="role" class="form-select" aria-label="Filter role">
                    <option value="">Semua role</option>
                    @foreach($roles as $roleOption)
                        <option value="{{ $roleOption->id }}" @selected($roleId === (int) $roleOption->id)>{{ $roleOption->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Cari</button>
            </div>
            @if($search !== '' || $roleId > 0)
                <div class="col-auto">
                    <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Hapus Filter</a>
                </div>
            @endif
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="text-nowrap">
                    <th scope="col" class="ps-3 ps-md-4">Nama</th>
                    <th scope="col">Email</th>
                    <th scope="col">Role</th>
                    <th scope="col">Terdaftar</th>
                    <th scope="col" class="text-end pe-3 pe-md-4">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $account)
                    @php
                        $roleName = $account->role?->name;
                        $badge = match ($roleName) {
                            'Admin' => 'text-bg-danger',
                            'Verifier' => 'text-bg-info',
                            default => 'text-bg-secondary',
                        };
                    @endphp
                    <tr>
                        <th scope="row" class="ps-3 ps-md-4 fw-semibold text-break">
                            {{ $account->name }}
                            @if($account->is(auth()->user()))
                                <span class="text-muted small fw-normal">(Anda)</span>
                            @endif
                        </th>
                        <td class="text-break">{{ $account->email }}</td>
                        <td><span class="badge {{ $badge }}">{{ $roleName ?? 'Tanpa role' }}</span></td>
                        <td class="text-nowrap">{{ $account->created_at?->format('d M Y') }}</td>
                        <td class="text-end pe-3 pe-md-4">
                            <a href="{{ route('admin.users.edit', $account) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">
                            {{ ($search !== '' || $roleId > 0) ? 'Tidak ada akun yang cocok dengan filter.' : 'Belum ada akun.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <div class="card-footer bg-white">
            {{ $users->links() }}
        </div>
    @endif
</div>
@endsection
