@php $totalReports = array_sum($stats); @endphp

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        @include('partials.stat-card', ['label' => 'Total Laporan', 'value' => $totalReports, 'color' => 'primary'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.stat-card', ['label' => 'Menunggu Pemeriksaan', 'value' => $stats['pending'] ?? 0, 'color' => 'warning'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.stat-card', ['label' => 'Perlu Revisi', 'value' => $stats['need_revision'] ?? 0, 'color' => 'danger'])
    </div>
    <div class="col-6 col-lg-3">
        @include('partials.stat-card', ['label' => 'Terverifikasi', 'value' => $stats['verified'] ?? 0, 'color' => 'success'])
    </div>
</div>

@if(($stats['need_revision'] ?? 0) > 0)
    <div class="alert alert-warning">
        Ada {{ $stats['need_revision'] }} laporan yang perlu Anda perbaiki.
        Buka detail laporan untuk membaca catatan dari Verifier.
    </div>
@endif

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h4 class="mb-0">Laporan Terbaru</h4>
    <div class="d-flex flex-wrap gap-2">
        @if($totalReports > 0)
            <a href="{{ route('reports.history') }}" class="btn btn-outline-primary">Lihat Semua Riwayat</a>
        @endif
        <a href="{{ route('reports.create') }}" class="btn btn-primary">Buat Laporan Baru</a>
    </div>
</div>

<div class="card shadow-sm mb-5">
    @if($reports->isEmpty())
        <div class="card-body text-center py-5">
            <h5 class="fw-bold">Belum ada laporan</h5>
            <p class="text-muted">Mulai dengan mengirim laporan nomor telepon yang Anda curigai sebagai penipuan.</p>
            <a href="{{ route('reports.create') }}" class="btn btn-primary">Buat Laporan Pertama</a>
        </div>
    @else
        <div class="card-body">
            @include('partials.my-reports-table', ['reports' => $reports])
        </div>

        @if($totalReports > $reports->count())
            <div class="card-footer bg-white text-muted small">
                Menampilkan {{ $reports->count() }} dari {{ $totalReports }} laporan.
                <a href="{{ route('reports.history') }}" class="text-decoration-none">Lihat semua</a>
            </div>
        @endif
    @endif
</div>