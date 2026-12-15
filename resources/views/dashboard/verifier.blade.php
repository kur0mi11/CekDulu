<dl class="stat-strip stat-strip-three mb-4">
    @include('partials.stat-card', ['label' => 'Antrean Baru', 'value' => $stats['pending'] ?? 0, 'color' => 'primary', 'icon' => 'inbox'])
    @include('partials.stat-card', ['label' => 'Menunggu Revisi Pelapor', 'value' => $stats['need_revision'] ?? 0, 'color' => 'warning', 'icon' => 'clock'])
    @include('partials.stat-card', ['label' => 'Selesai Saya Periksa', 'value' => $stats['done'] ?? 0, 'color' => 'success', 'icon' => 'check-circle'])
</dl>

<div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h2 class="section-title mb-1">Tugas Pemeriksaan</h2>
            <p class="text-muted small mb-0">Periksa kelengkapan, konsistensi kronologi, dan bukti. Teruskan ke Admin atau minta pelapor merevisi.</p>
        </div>
        <a href="{{ route('verifier.index') }}" class="btn btn-primary text-nowrap">Buka Antrean</a>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h2 class="section-title mb-1">Riwayat Pemeriksaan</h2>
            <p class="text-muted small mb-0">Laporan yang sudah selesai Anda periksa.</p>
        </div>
        <a href="{{ route('verifier.index') }}#riwayat-pane" class="btn btn-outline-secondary text-nowrap">Lihat Riwayat</a>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h2 class="section-title mb-1">
                Pemeriksaan Sanggahan
                <span class="badge bg-primary ms-1">{{ $disputeStats['active'] ?? 0 }}</span>
            </h2>
            <p class="text-muted small mb-0">Verifikasi kepemilikan nomor dan periksa bukti pengajuan sanggahan.</p>
        </div>
        <a href="{{ route('verifier.index') }}#sanggahan-antrean-pane" class="btn btn-primary text-nowrap">Buka Antrean Sanggahan</a>
    </div>
</div>

<div class="card shadow-sm mb-5">
    <div class="card-body d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
        <div>
            <h2 class="section-title mb-1">
                Riwayat Sanggahan
                <span class="badge bg-secondary ms-1">{{ $disputeStats['done'] ?? 0 }}</span>
            </h2>
            <p class="text-muted small mb-0">Pengajuan sanggahan yang sudah selesai Anda periksa.</p>
        </div>
        <a href="{{ route('verifier.index') }}#sanggahan-riwayat-pane" class="btn btn-outline-secondary text-nowrap">Lihat Riwayat Sanggahan</a>
    </div>
</div>
