<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CekDulu - Platform Anti Penipuan')</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('css/content.css') }}">

    <style>
        body { font-family: 'Poppins', sans-serif; }

        .navbar .nav-link {
            color: rgba(255, 255, 255, 0.85);
            font-size: 0.92rem;
            border-radius: 0.375rem;
            transition: color 0.15s ease, background-color 0.15s ease;
        }
        .navbar .nav-link:hover,
        .navbar .nav-link:focus,
        .navbar .nav-link.active {
            color: #fff;
            background-color: rgba(255, 255, 255, 0.16);
        }
        .navbar .nav-link.active {
            font-weight: 600;
        }

        .password-toggle-btn {
            border-color: #dee2e6;
            color: #6c757d;
            background-color: #fff;
            cursor: pointer;
            transition: color 0.15s ease-in-out, background-color 0.15s ease-in-out, border-color 0.15s ease-in-out;
        }
        .password-toggle-btn:hover {
            color: #0d6efd;
            background-color: #f8f9fa;
            border-color: #dee2e6;
        }
        .form-control:focus + .password-toggle-btn,
        .password-toggle-btn:focus {
            border-color: #86b7fe;
            box-shadow: none;
        }
        .form-control.is-invalid + .password-toggle-btn {
            border-color: #dc3545;
        }
        .input-group:has(.form-control.is-invalid) .password-toggle-btn {
            border-color: #dc3545;
        }
        .input-group .form-control.is-invalid {
            background-image: none;
            padding-right: 0.75rem;
        }
    </style>
</head>
<body class="bg-light">

    @php
        $role = Auth::check() ? Auth::user()->role?->name : null;
    @endphp

    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm py-2">
        <div class="container">
            <a class="navbar-brand fw-bold me-lg-4" href="{{ url('/') }}">CekDulu<span class="text-warning" aria-hidden="true">.</span></a>

            <button class="btn btn-outline-light btn-sm d-lg-none" type="button"
                    data-bs-toggle="collapse" data-bs-target="#navbarNav"
                    aria-controls="navbarNav" aria-expanded="false" aria-label="Buka menu">
                Menu
            </button>

            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto align-items-lg-center gap-1 pt-2 pt-lg-0">
                    <li class="nav-item">
                        <a class="nav-link px-3 text-nowrap {{ request()->is('/') ? 'active' : '' }}" href="{{ url('/') }}">Cek Nomor</a>
                    </li>

                    @auth
                        <li class="nav-item">
                            <a class="nav-link px-3 text-nowrap {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">Dashboard</a>
                        </li>

                        @if($role === 'User')
                            <li class="nav-item">
                                <a class="nav-link px-3 text-nowrap {{ request()->routeIs('reports.history', 'disputes.*') ? 'active' : '' }}" href="{{ route('reports.history') }}">Riwayat Laporan</a>
                            </li>
                        @elseif($role === 'Verifier')
                            <li class="nav-item">
                                <a class="nav-link px-3 text-nowrap {{ request()->routeIs('verifier.*') ? 'active' : '' }}" href="{{ route('verifier.index') }}">Antrean</a>
                            </li>
                        @elseif($role === 'Admin')
                            <li class="nav-item">
                                <a class="nav-link px-3 text-nowrap {{ request()->routeIs('admin.index', 'admin.reports.*', 'admin.disputes.*') ? 'active' : '' }}" href="{{ route('admin.index') }}">Moderasi</a>
                            </li>
                            <li class="nav-item dropdown">
                                <a class="nav-link dropdown-toggle px-3 text-nowrap {{ request()->routeIs('admin.categories.*', 'admin.users.*') ? 'active' : '' }}"
                                   href="#" id="manageDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    Kelola
                                </a>
                                <ul class="dropdown-menu shadow border-0 mt-lg-2" aria-labelledby="manageDropdown">
                                    <li>
                                        <a class="dropdown-item {{ request()->routeIs('admin.categories.*') ? 'active' : '' }}" href="{{ route('admin.categories.index') }}">
                                            Kelola Kategori
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                                            Kelola Akun
                                        </a>
                                    </li>
                                </ul>
                            </li>
                        @endif
                    @endauth
                </ul>

                <ul class="navbar-nav ms-auto align-items-lg-center gap-2 pt-2 pt-lg-0">
                    @if(!$role || $role === 'User')
                        <li class="nav-item">
                            <a class="btn btn-warning btn-sm rounded-pill px-3 fw-semibold text-nowrap" href="{{ route('reports.create') }}">
                                Buat Laporan
                            </a>
                        </li>
                    @endif

                    @guest
                        <li class="nav-item">
                            <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm rounded-pill px-3 text-nowrap">Login</a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('register') }}" class="btn btn-light text-primary btn-sm rounded-pill px-3 fw-semibold text-nowrap">Register</a>
                        </li>
                    @else
                        <li class="nav-item dropdown">
                            @php
                                $unreadCount = Auth::user()->unreadNotifications()->count();
                                $recentNotifications = Auth::user()->notifications()->latest()->take(5)->get();
                            @endphp
                            <a class="nav-link position-relative px-2 py-1 text-nowrap" href="#" id="notifDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false" title="Notifikasi" aria-label="Notifikasi">
                                <i class="bi bi-bell-fill"></i>
                                @if($unreadCount > 0)
                                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.65rem;">
                                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                                        <span class="visually-hidden">notifikasi belum dibaca</span>
                                    </span>
                                @endif
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2 mt-lg-2" aria-labelledby="notifDropdown" style="width: 320px; max-width: 90vw;">
                                <li class="d-flex justify-content-between align-items-center px-2 py-1 border-bottom mb-2">
                                    <span class="fw-bold small">Notifikasi ({{ $unreadCount }} baru)</span>
                                    @if($unreadCount > 0)
                                        <form action="{{ route('notifications.markAllAsRead') }}" method="POST" class="m-0 p-0">
                                            @csrf
                                            <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.75rem;">Tandai dibaca</button>
                                        </form>
                                    @endif
                                </li>
                                @forelse($recentNotifications as $notif)
                                    @php
                                        $nData = $notif->data;
                                        $badgeBg = $nData['badge_class'] ?? 'primary';
                                        $nIcon = $nData['icon'] ?? 'bell-fill';
                                    @endphp
                                    <li>
                                        <a class="dropdown-item rounded p-2 mb-1 {{ $notif->read_at ? 'text-muted' : 'bg-light fw-medium' }}" href="{{ route('notifications.readAndRedirect', $notif->id) }}">
                                            <div class="d-flex align-items-start gap-2">
                                                <span class="badge rounded-circle p-2 bg-{{ $badgeBg }}-subtle text-{{ $badgeBg }} mt-1">
                                                    <i class="bi bi-{{ $nIcon }}"></i>
                                                </span>
                                                <div class="w-100 overflow-hidden">
                                                    <div class="fw-semibold text-dark text-truncate" style="font-size: 0.85rem;">{{ $nData['title'] ?? 'Pemberitahuan' }}</div>
                                                    <div class="text-muted small text-truncate" style="font-size: 0.75rem;">{{ $nData['message'] ?? '' }}</div>
                                                    <small class="text-secondary" style="font-size: 0.7rem;">{{ $notif->created_at->diffForHumans() }}</small>
                                                </div>
                                            </div>
                                        </a>
                                    </li>
                                @empty
                                    <li class="text-center py-3 text-muted small">
                                        Tidak ada notifikasi
                                    </li>
                                @endforelse
                                <li class="border-top pt-2 text-center mt-1">
                                    <a href="{{ route('notifications.index') }}" class="btn btn-outline-primary btn-sm w-100 py-1" style="font-size: 0.8rem;">
                                        Lihat Semua Notifikasi
                                    </a>
                                </li>
                            </ul>
                        </li>

                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle px-2 py-1 d-flex align-items-center gap-2 text-nowrap {{ request()->routeIs('profile.*') ? 'active' : '' }}"
                               href="#" id="accountDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="bi bi-person-circle" aria-hidden="true"></i>
                                <span>{{ Auth::user()->name }}</span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-lg-2" aria-labelledby="accountDropdown" style="min-width: 200px;">
                                <li class="px-3 py-2 border-bottom">
                                    <div class="fw-semibold small text-dark">{{ Auth::user()->name }}</div>
                                    @if($role !== 'User')
                                        <div class="text-muted" style="font-size: 0.75rem;">{{ $role }}</div>
                                    @endif
                                </li>
                                @if(in_array($role, ['User', 'Verifier'], true))
                                    <li class="p-1 pb-0">
                                        <a class="dropdown-item rounded d-flex align-items-center gap-2 {{ request()->routeIs('profile.*') ? 'active' : '' }}"
                                           href="{{ route('profile.show') }}" @if(request()->routeIs('profile.show')) aria-current="page" @endif>
                                            <i class="bi bi-person" aria-hidden="true"></i>
                                            Profil Saya
                                        </a>
                                    </li>
                                @endif
                                <li class="p-1">
                                    <form action="{{ route('logout') }}" method="POST" class="m-0">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger rounded d-flex align-items-center gap-2">
                                            <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                                            Logout
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @endguest
                </ul>
            </div>
        </div>
    </nav>

    <main class="container {{ request()->routeIs('login', 'register') ? 'mt-4' : 'app-content' }}" id="main-content">
        @if(session('success'))
            <div class="alert alert-success" role="status">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    @include('partials.password-toggle-script')
    @stack('scripts')

</body>
</html>
