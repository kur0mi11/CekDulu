@extends('layouts.app')

@section('title', 'Pemeriksaan Sanggahan - CekDulu')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="page-title mb-1">Pemeriksaan Sanggahan</h1>
        <p class="text-muted small mb-0">Verifikasi kepemilikan nomor, periksa bukti pemulihan, dan tinjau riwayat sanggahan yang Anda proses.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Kembali ke Dashboard</a>
</div>

<div class="card shadow-sm mb-5">
    <div class="card-header bg-white pt-3 pb-0">
        <form action="{{ route('verifier.disputes.index') }}" method="GET" class="row g-2 mb-3">
            <div class="col-md-6 col-lg-5">
                <input type="text" name="search" class="form-control" placeholder="Cari nama pengaju atau nomor telepon" value="{{ request('search') }}">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Cari</button>
            </div>
            @if(request('search'))
                <div class="col-auto">
                    <a href="{{ route('verifier.disputes.index') }}" class="btn btn-outline-secondary">Hapus Filter</a>
                </div>
            @endif
        </form>

        <ul class="nav nav-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ ($activeTab ?? 'antrean') === 'antrean' ? 'active' : '' }}" id="antrean-tab"
                        data-bs-toggle="tab" data-bs-target="#antrean-pane" type="button" role="tab"
                        aria-controls="antrean-pane" aria-selected="{{ ($activeTab ?? 'antrean') === 'antrean' ? 'true' : 'false' }}">
                    Antrean Sanggahan <span class="badge bg-primary ms-1">{{ $antrean->total() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ ($activeTab ?? 'antrean') === 'riwayat' ? 'active' : '' }}" id="riwayat-tab"
                        data-bs-toggle="tab" data-bs-target="#riwayat-pane" type="button" role="tab"
                        aria-controls="riwayat-pane" aria-selected="{{ ($activeTab ?? 'antrean') === 'riwayat' ? 'true' : 'false' }}">
                    Riwayat Sanggahan <span class="badge bg-secondary ms-1">{{ $riwayat->total() }}</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content">
        <div class="tab-pane fade {{ ($activeTab ?? 'antrean') === 'antrean' ? 'show active' : '' }}"
             id="antrean-pane" role="tabpanel" aria-labelledby="antrean-tab" tabindex="0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Antrean sanggahan yang menunggu pemeriksaan</caption>
                    <thead class="table-light">
                        <tr class="small text-nowrap">
                            <th scope="col" class="ps-3 ps-md-4 py-3">Nomor Telepon / Diajukan</th>
                            <th scope="col">Pengaju</th>
                            <th scope="col">Rentang Peretasan</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="pe-3 pe-md-4 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($antrean as $dispute)
                            <tr>
                                <th scope="row" class="ps-3 ps-md-4 py-3 text-nowrap">
                                    <div class="phone-number">{{ $dispute->reported_value }}</div>
                                    <time class="small fw-normal text-muted" datetime="{{ $dispute->created_at->toIso8601String() }}">
                                        {{ $dispute->created_at->format('d M Y, H:i') }} WIB
                                    </time>
                                </th>
                                <td class="text-break">{{ $dispute->user->name ?? '-' }}</td>
                                <td class="text-nowrap">{{ $dispute->incident_start_date->format('d M Y') }} – {{ $dispute->incident_end_date->format('d M Y') }}</td>
                                <td>@include('partials.dispute-status-badge', ['dispute' => $dispute])</td>
                                <td class="pe-3 pe-md-4 text-end text-nowrap">
                                    <a href="{{ route('verifier.disputes.show', $dispute->id) }}" class="btn btn-sm btn-primary">Periksa</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    {{ request('search') ? 'Tidak ada sanggahan di antrean yang cocok dengan pencarian.' : 'Belum ada antrean sanggahan.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($antrean->hasPages())
                <div class="card-footer bg-white">
                    {{ $antrean->links() }}
                </div>
            @endif
        </div>

        <div class="tab-pane fade {{ ($activeTab ?? 'antrean') === 'riwayat' ? 'show active' : '' }}"
             id="riwayat-pane" role="tabpanel" aria-labelledby="riwayat-tab" tabindex="0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Riwayat sanggahan yang sudah diperiksa</caption>
                    <thead class="table-light">
                        <tr class="small text-nowrap">
                            <th scope="col" class="ps-3 ps-md-4 py-3">Nomor Telepon / Diperbarui</th>
                            <th scope="col">Pengaju</th>
                            <th scope="col">Rentang Peretasan</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="pe-3 pe-md-4 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayat as $dispute)
                            <tr>
                                <th scope="row" class="ps-3 ps-md-4 py-3 text-nowrap">
                                    <div class="phone-number">{{ $dispute->reported_value }}</div>
                                    <time class="small fw-normal text-muted" datetime="{{ $dispute->updated_at->toIso8601String() }}">
                                        {{ $dispute->updated_at->format('d M Y, H:i') }} WIB
                                    </time>
                                </th>
                                <td class="text-break">{{ $dispute->user->name ?? '-' }}</td>
                                <td class="text-nowrap">{{ $dispute->incident_start_date->format('d M Y') }} – {{ $dispute->incident_end_date->format('d M Y') }}</td>
                                <td>@include('partials.dispute-status-badge', ['dispute' => $dispute])</td>
                                <td class="pe-3 pe-md-4 text-end text-nowrap">
                                    <a href="{{ route('verifier.disputes.show', $dispute->id) }}" class="btn btn-sm btn-outline-secondary">Lihat Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    {{ request('search') ? 'Tidak ada riwayat sanggahan yang cocok dengan pencarian.' : 'Anda belum memeriksa sanggahan apa pun.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($riwayat->hasPages())
                <div class="card-footer bg-white">
                    {{ $riwayat->links() }}
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const verifierDisputeTabs = {
        '#antrean-pane': 'antrean-tab',
        '#riwayat-pane': 'riwayat-tab',
    };
    const verifierDisputeTab = document.getElementById(verifierDisputeTabs[window.location.hash]);
    if (verifierDisputeTab && window.bootstrap) {
        bootstrap.Tab.getOrCreateInstance(verifierDisputeTab).show();
    }
</script>
@endpush
