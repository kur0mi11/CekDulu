@php $totalReports = array_sum($stats); @endphp

<dl class="stat-strip stat-strip-four mb-4">
    @include('partials.stat-card', ['label' => 'Total Laporan', 'value' => $totalReports, 'color' => 'primary', 'icon' => 'file-earmark-text'])
    @include('partials.stat-card', ['label' => 'Menunggu Pemeriksaan', 'value' => $stats['pending'] ?? 0, 'color' => 'warning', 'icon' => 'clock'])
    @include('partials.stat-card', ['label' => 'Perlu Revisi', 'value' => $stats['need_revision'] ?? 0, 'color' => 'danger', 'icon' => 'pencil-square'])
    @include('partials.stat-card', ['label' => 'Terverifikasi', 'value' => $stats['verified'] ?? 0, 'color' => 'success', 'icon' => 'check-circle'])
</dl>

@if(($stats['need_revision'] ?? 0) > 0)
    <div class="alert alert-warning">
        Ada {{ $stats['need_revision'] }} laporan yang perlu Anda perbaiki.
        Buka detail laporan untuk membaca catatan dari Verifier.
    </div>
@endif

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="section-title mb-0">Laporan Terbaru</h2>
    @if($totalReports > 0)
        <a href="{{ route('reports.history') }}" class="btn btn-outline-primary">Lihat Semua Riwayat</a>
    @endif
</div>

<div class="card shadow-sm mb-5">
    @if($reports->isEmpty())
        <div class="card-body text-center py-5">
            <h5 class="fw-bold">Belum ada laporan</h5>
            <p class="text-muted">Mulai dengan mengirim laporan nomor telepon yang Anda curigai sebagai penipuan.</p>
            <a href="{{ route('reports.create') }}" class="btn btn-primary">Buat Laporan Pertama</a>
        </div>
    @else
        @include('partials.my-reports-table', ['reports' => $reports])

        @if($totalReports > $reports->count())
            <div class="card-footer bg-white text-muted small">
                Menampilkan {{ $reports->count() }} dari {{ $totalReports }} laporan.
                <a href="{{ route('reports.history') }}" class="text-decoration-none">Lihat semua</a>
            </div>
        @endif
    @endif
</div>

@php $totalDisputes = array_sum($disputeStats ?? []); @endphp
@if($totalDisputes > 0)
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="section-title mb-0">Sanggahan Terbaru</h2>
        <a href="{{ route('reports.history') }}#riwayat-sanggahan" class="btn btn-outline-primary">Lihat Semua Sanggahan</a>
    </div>

    <div class="card shadow-sm mb-5">
        @include('partials.my-disputes-table', ['disputes' => $disputes])

        @if($totalDisputes > $disputes->count())
            <div class="card-footer bg-white text-muted small">
                Menampilkan {{ $disputes->count() }} dari {{ $totalDisputes }} sanggahan.
                <a href="{{ route('reports.history') }}#riwayat-sanggahan" class="text-decoration-none">Lihat semua</a>
            </div>
        @endif
    </div>
@endif
