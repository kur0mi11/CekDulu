<dl class="stat-strip stat-strip-six mb-4">
    @include('partials.stat-card', ['label' => 'Menunggu Peninjauan', 'value' => $stats['pending_admin_review'] ?? 0, 'color' => 'danger', 'icon' => 'inbox'])
    @include('partials.stat-card', ['label' => 'Terverifikasi', 'value' => $stats['verified'] ?? 0, 'color' => 'success', 'icon' => 'check-circle'])
    @include('partials.stat-card', ['label' => 'Ditolak', 'value' => $stats['rejected'] ?? 0, 'color' => 'secondary', 'icon' => 'x-circle'])
    @include('partials.stat-card', ['label' => 'Total Laporan', 'value' => array_sum($stats), 'color' => 'primary', 'icon' => 'file-earmark-text'])
    @include('partials.stat-card', ['label' => 'Di Tahap Verifier', 'value' => $stats['pending'] ?? 0, 'color' => 'warning', 'icon' => 'clock'])
    @include('partials.stat-card', ['label' => 'Menunggu Revisi Pelapor', 'value' => $stats['need_revision'] ?? 0, 'color' => 'info', 'icon' => 'clock'])
</dl>

<div class="card shadow-sm mb-5">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h2 class="section-title mb-0">Antrean Moderasi Terbaru</h2>
        <a href="{{ route('admin.index') }}" class="btn btn-sm btn-outline-primary">Buka Semua Antrean</a>
    </div>

    @if($queue->isEmpty())
        <div class="card-body text-center text-muted py-5">
            Tidak ada laporan yang menunggu keputusan akhir.
        </div>
    @else
        <div class="list-group list-group-flush">
            @foreach($queue as $item)
                <div class="list-group-item d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <div class="fw-bold">{{ $item->reported_value }}</div>
                        <div class="text-muted small">
                            {{ $item->category->name ?? '-' }} | dikirim {{ $item->created_at->format('d M Y, H:i') }} WIB
                        </div>
                    </div>
                    <a href="{{ route('admin.reports.show', $item->id) }}" class="btn btn-sm btn-primary">Tinjau</a>
                </div>
            @endforeach
        </div>
    @endif
</div>

<div class="card shadow-sm mb-5">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h2 class="section-title mb-0">
            Antrean Sanggahan Terbaru
            <span class="badge bg-primary ms-1">{{ $disputeStats['pending_admin_review'] ?? 0 }}</span>
        </h2>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.index') }}#sanggahan-riwayat-pane" class="btn btn-sm btn-outline-secondary">Riwayat Sanggahan</a>
            <a href="{{ route('admin.index') }}#sanggahan-antrean-pane" class="btn btn-sm btn-outline-primary">Buka Semua Sanggahan</a>
        </div>
    </div>

    @if(($disputeQueue ?? collect())->isEmpty())
        <div class="card-body text-center text-muted py-5">
            Tidak ada pengajuan sanggahan yang menunggu keputusan akhir.
        </div>
    @else
        <div class="list-group list-group-flush">
            @foreach($disputeQueue as $item)
                <div class="list-group-item d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <div class="fw-bold phone-number">{{ $item->reported_value }}</div>
                        <div class="text-muted small">
                            {{ $item->user->name ?? '-' }} | diajukan {{ $item->created_at->format('d M Y, H:i') }} WIB
                        </div>
                    </div>
                    <a href="{{ route('admin.disputes.show', $item->id) }}" class="btn btn-sm btn-primary">Tinjau</a>
                </div>
            @endforeach
        </div>
    @endif
</div>
