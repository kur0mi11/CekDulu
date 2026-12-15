@extends('layouts.app')

@section('title', 'Moderasi Sanggahan - CekDulu')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="page-title mb-1">Moderasi Sanggahan</h1>
        <p class="text-muted small mb-0">Tetapkan keputusan akhir untuk pengajuan sanggahan nomor yang diteruskan Verifier.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Kembali ke Dashboard</a>
</div>

<div class="card shadow-sm mb-5">
    <div class="card-header bg-white pt-3 pb-0">
        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ ($activeTab ?? 'antrean') === 'antrean' ? 'active' : '' }}" id="antrean-tab"
                        data-bs-toggle="tab" data-bs-target="#antrean-pane" type="button" role="tab"
                        aria-controls="antrean-pane" aria-selected="{{ ($activeTab ?? 'antrean') === 'antrean' ? 'true' : 'false' }}">
                    Menunggu Peninjauan <span class="badge bg-primary ms-1">{{ $queue->total() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ ($activeTab ?? 'antrean') === 'riwayat' ? 'active' : '' }}" id="riwayat-tab"
                        data-bs-toggle="tab" data-bs-target="#riwayat-pane" type="button" role="tab"
                        aria-controls="riwayat-pane" aria-selected="{{ ($activeTab ?? 'antrean') === 'riwayat' ? 'true' : 'false' }}">
                    Riwayat Keputusan <span class="badge bg-secondary ms-1">{{ $history->total() }}</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content">
        <div class="tab-pane fade {{ ($activeTab ?? 'antrean') === 'antrean' ? 'show active' : '' }}"
             id="antrean-pane" role="tabpanel" aria-labelledby="antrean-tab" tabindex="0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Sanggahan yang menunggu peninjauan</caption>
                    <thead class="table-light">
                        <tr class="small text-nowrap">
                            <th scope="col" class="ps-3 ps-md-4 py-3">Nomor Telepon / Diajukan</th>
                            <th scope="col">Pengaju</th>
                            <th scope="col">Rentang Peretasan</th>
                            <th scope="col">Verifier</th>
                            <th scope="col" class="pe-3 pe-md-4 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($queue as $dispute)
                            <tr>
                                <th scope="row" class="ps-3 ps-md-4 py-3 text-nowrap">
                                    <div class="phone-number">{{ $dispute->reported_value }}</div>
                                    <time class="small fw-normal text-muted" datetime="{{ $dispute->created_at->toIso8601String() }}">
                                        {{ $dispute->created_at->format('d M Y, H:i') }} WIB
                                    </time>
                                </th>
                                <td class="text-break">{{ $dispute->user->name ?? '—' }}</td>
                                <td class="text-nowrap">{{ $dispute->incident_start_date->format('d M Y') }} – {{ $dispute->incident_end_date->format('d M Y') }}</td>
                                <td>{{ $dispute->verifier->name ?? '—' }}</td>
                                <td class="pe-3 pe-md-4 text-end text-nowrap">
                                    <a href="{{ route('admin.disputes.show', $dispute->id) }}" class="btn btn-sm btn-primary">Tinjau</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">Tidak ada sanggahan yang menunggu moderasi akhir.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($queue->hasPages())
                <div class="card-footer bg-white">
                    {{ $queue->links() }}
                </div>
            @endif
        </div>

        <div class="tab-pane fade {{ ($activeTab ?? 'antrean') === 'riwayat' ? 'show active' : '' }}"
             id="riwayat-pane" role="tabpanel" aria-labelledby="riwayat-tab" tabindex="0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Riwayat keputusan sanggahan</caption>
                    <thead class="table-light">
                        <tr class="small text-nowrap">
                            <th scope="col" class="ps-3 ps-md-4 py-3">Nomor Telepon / Waktu Keputusan</th>
                            <th scope="col">Pengaju</th>
                            <th scope="col">Keputusan</th>
                            <th scope="col">Admin</th>
                            <th scope="col" class="pe-3 pe-md-4 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($history as $dispute)
                            <tr>
                                <th scope="row" class="ps-3 ps-md-4 py-3 text-nowrap">
                                    <div class="phone-number">{{ $dispute->reported_value }}</div>
                                    <time class="small fw-normal text-muted" datetime="{{ $dispute->updated_at->toIso8601String() }}">
                                        {{ $dispute->updated_at->format('d M Y, H:i') }} WIB
                                    </time>
                                </th>
                                <td class="text-break">{{ $dispute->user->name ?? '—' }}</td>
                                <td>@include('partials.dispute-status-badge', ['dispute' => $dispute])</td>
                                <td>{{ $dispute->admin->name ?? '—' }}</td>
                                <td class="pe-3 pe-md-4 text-end text-nowrap">
                                    <a href="{{ route('admin.disputes.show', $dispute->id) }}" class="btn btn-sm btn-outline-secondary">Lihat Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">Belum ada keputusan sanggahan yang ditetapkan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($history->hasPages())
                <div class="card-footer bg-white">
                    {{ $history->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const adminDisputeTabs = {
        '#antrean-pane': 'antrean-tab',
        '#riwayat-pane': 'riwayat-tab',
    };
    const adminDisputeTab = document.getElementById(adminDisputeTabs[window.location.hash]);
    if (adminDisputeTab && window.bootstrap) {
        bootstrap.Tab.getOrCreateInstance(adminDisputeTab).show();
    }
</script>
@endpush
