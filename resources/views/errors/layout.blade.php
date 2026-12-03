<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('code') - @yield('title') - CekDulu</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/content.css') }}">
    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>
<body class="bg-light d-flex flex-column min-vh-100">
    <nav class="navbar navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ url('/') }}">CekDulu<span class="text-warning" aria-hidden="true">.</span></a>
        </div>
    </nav>

    <main class="container app-content flex-grow-1 d-flex align-items-center justify-content-center py-5">
        <div class="card shadow-sm w-100" style="max-width: 540px;">
            <div class="card-body p-4 p-md-5 text-center">
                <p class="display-4 fw-bold text-primary mb-2">@yield('code')</p>
                <h1 class="h4 fw-bold mb-3">@yield('title')</h1>
                <p class="text-muted mb-4">@yield('message')</p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke Cek Nomor</a>
                    @yield('actions')
                </div>
            </div>
        </div>
    </main>
</body>
</html>
