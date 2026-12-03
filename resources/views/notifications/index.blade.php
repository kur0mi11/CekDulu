@extends('layouts.app')

@section('title', 'Notifikasi - CekDulu')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Notifikasi</h3>
        <p class="text-muted small mb-0">Pemberitahuan terkait perkembangan laporan Anda.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        @if($unreadCount > 0)
            <form action="{{ route('notifications.markAllAsRead') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-outline-primary">Tandai Semua Sudah Dibaca</button>
            </form>
        @endif
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Kembali ke Dashboard</a>
    </div>
</div>

<div class="card shadow-sm mb-5">
    <div class="card-header bg-white pt-3 pb-2">
        <ul class="nav nav-pills gap-1 flex-wrap">
            <li class="nav-item">
                <a class="nav-link {{ empty($filter) ? 'active' : '' }}" href="{{ route('notifications.index') }}">
                    Semua <span class="badge text-bg-secondary ms-1">{{ $totalCount }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ $filter === 'unread' ? 'active' : '' }}" href="{{ route('notifications.index', ['filter' => 'unread']) }}">
                    Belum Dibaca <span class="badge text-bg-secondary ms-1">{{ $unreadCount }}</span>
                </a>
            </li>
        </ul>
    </div>

    @if($notifications->isEmpty())
        <div class="card-body text-center py-5">
            <h5 class="fw-semibold mb-2">Tidak ada notifikasi</h5>
            <p class="text-muted small mb-0">
                {{ $filter === 'unread' ? 'Semua notifikasi sudah Anda baca.' : 'Belum ada notifikasi aktivitas untuk akun Anda saat ini.' }}
            </p>
        </div>
    @else
        <div class="list-group list-group-flush">
            @foreach($notifications as $notification)
                @php
                    $data = $notification->data;
                    $isUnread = is_null($notification->read_at);
                    $badgeClass = $data['badge_class'] ?? 'primary';
                    $icon = $data['icon'] ?? 'bell-fill';
                @endphp
                <div class="list-group-item p-3 {{ $isUnread ? 'bg-light border-start border-primary border-4' : '' }}">
                    <div class="d-flex align-items-start gap-3">
                        <div class="flex-shrink-0">
                            <span class="badge rounded-circle p-2 bg-{{ $badgeClass }}-subtle text-{{ $badgeClass }} fs-6">
                                <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
                            </span>
                        </div>

                        <div class="flex-grow-1">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                <h6 class="mb-0 fw-semibold {{ $isUnread ? 'text-dark' : 'text-secondary' }}">
                                    {{ $data['title'] ?? 'Pemberitahuan' }}
                                    @if($isUnread)
                                        <span class="badge text-bg-primary ms-1">Baru</span>
                                    @endif
                                </h6>
                                <time class="small text-muted" datetime="{{ $notification->created_at->toIso8601String() }}">
                                    {{ $notification->created_at->diffForHumans() }}
                                </time>
                            </div>

                            <p class="mb-2 text-muted small">
                                {{ $data['message'] ?? '' }}
                            </p>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <a href="{{ route('notifications.readAndRedirect', $notification->id) }}" class="btn btn-sm btn-primary">
                                    Lihat Detail
                                </a>

                                @if($isUnread)
                                    <form action="{{ route('notifications.markAsRead', $notification->id) }}" method="POST" class="d-inline m-0">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                            Tandai Dibaca
                                        </button>
                                    </form>
                                @endif

                                <form action="{{ route('notifications.destroy', $notification->id) }}" method="POST" class="d-inline m-0" onsubmit="return confirm('Hapus notifikasi ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if($notifications->hasPages())
            <div class="card-footer bg-white">
                {{ $notifications->links() }}
            </div>
        @endif
    @endif
</div>
@endsection
