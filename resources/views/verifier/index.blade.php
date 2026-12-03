@extends('layouts.app')

@section('title', 'Pemeriksaan Laporan - CekDulu')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Pemeriksaan Laporan</h3>
        <p class="text-muted small mb-0">Periksa laporan yang baru masuk dan tinjau riwayat pemeriksaan Anda.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Kembali ke Dashboard</a>
</div>

<div class="card shadow-sm mb-5">
    <div class="card-header bg-white pt-3 pb-0">
        <form action="{{ route('verifier.index') }}" method="GET" class="row g-2 mb-3">
            <div class="col-md-6 col-lg-5">
                <input type="text" name="search" class="form-control" placeholder="Cari nama pelapor atau nomor telepon" value="{{ request('search') }}">
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary">Cari</button>
            </div>
            @if(request('search'))
                <div class="col-auto">
                    <a href="{{ route('verifier.index') }}" class="btn btn-outline-secondary">Hapus Filter</a>
                </div>
            @endif
        </form>

        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ ($activeTab ?? 'antrean') === 'antrean' ? 'active' : '' }}" id="antrean-tab" data-bs-toggle="tab" data-bs-target="#antrean-pane"
                        type="button" role="tab" aria-controls="antrean-pane" aria-selected="{{ ($activeTab ?? 'antrean') === 'antrean' ? 'true' : 'false' }}">
                    Antrean Pemeriksaan <span class="badge bg-primary ms-1">{{ $antrean->total() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link {{ ($activeTab ?? 'antrean') === 'riwayat' ? 'active' : '' }}" id="riwayat-tab" data-bs-toggle="tab" data-bs-target="#riwayat-pane"
                        type="button" role="tab" aria-controls="riwayat-pane" aria-selected="{{ ($activeTab ?? 'antrean') === 'riwayat' ? 'true' : 'false' }}">
                    Riwayat Pemeriksaan <span class="badge bg-secondary ms-1">{{ $riwayat->total() }}</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content">
        <div class="tab-pane fade {{ ($activeTab ?? 'antrean') === 'antrean' ? 'show active' : '' }}" id="antrean-pane" role="tabpanel" aria-labelledby="antrean-tab" tabindex="0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Antrean laporan menunggu pemeriksaan</caption>
                    <thead class="table-light">
                        <tr class="small text-nowrap">
                            <th scope="col" class="ps-3 ps-md-4 py-3">Nomor Telepon / Dikirim</th>
                            <th scope="col">Pelapor</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Keterangan</th>
                            <th scope="col" class="pe-3 pe-md-4 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($antrean as $laporan)
                            <tr>
                                <th scope="row" class="ps-3 ps-md-4 py-3 text-nowrap">
                                    <div>{{ $laporan->reported_value }}</div>
                                    <time class="small fw-normal text-muted" datetime="{{ $laporan->created_at->toIso8601String() }}">
                                        {{ $laporan->created_at->format('d M Y, H:i') }} WIB
                                    </time>
                                </th>
                                <td class="text-break">{{ $laporan->user->name ?? '-' }}</td>
                                <td class="text-break">{{ $laporan->category->name ?? '-' }}</td>
                                <td>
                                    @if($laporan->revision_note)
                                        <span class="badge bg-info text-dark">Dikirim ulang setelah revisi</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Laporan baru</span>
                                    @endif
                                </td>
                                <td class="pe-3 pe-md-4 text-end text-nowrap">
                                    <a href="{{ route('verifier.reports.show', $laporan->id) }}" class="btn btn-sm btn-primary">Periksa</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    {{ request('search') ? 'Tidak ada laporan di antrean yang cocok dengan pencarian.' : 'Tidak ada laporan yang menunggu diperiksa.' }}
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

        <div class="tab-pane fade {{ ($activeTab ?? 'antrean') === 'riwayat' ? 'show active' : '' }}" id="riwayat-pane" role="tabpanel" aria-labelledby="riwayat-tab" tabindex="0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Riwayat laporan yang sudah diperiksa</caption>
                    <thead class="table-light">
                        <tr class="small text-nowrap">
                            <th scope="col" class="ps-3 ps-md-4 py-3">Nomor Telepon / Diperbarui</th>
                            <th scope="col">Pelapor</th>
                            <th scope="col">Kategori</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="pe-3 pe-md-4 text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($riwayat as $laporan)
                            <tr>
                                <th scope="row" class="ps-3 ps-md-4 py-3 text-nowrap">
                                    <div>{{ $laporan->reported_value }}</div>
                                    <time class="small fw-normal text-muted" datetime="{{ $laporan->updated_at->toIso8601String() }}">
                                        {{ $laporan->updated_at->format('d M Y, H:i') }} WIB
                                    </time>
                                </th>
                                <td class="text-break">{{ $laporan->user->name ?? '-' }}</td>
                                <td class="text-break">{{ $laporan->category->name ?? '-' }}</td>
                                <td>@include('partials.status-badge', ['report' => $laporan])</td>
                                <td class="pe-3 pe-md-4 text-end text-nowrap">
                                    <a href="{{ route('verifier.reports.show', $laporan->id) }}" class="btn btn-sm btn-outline-secondary">Lihat Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    {{ request('search') ? 'Tidak ada riwayat yang cocok dengan pencarian.' : 'Anda belum memeriksa laporan apa pun.' }}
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
    const verifierTabs = {
        '#antrean-pane': 'antrean-tab',
        '#riwayat-pane': 'riwayat-tab',
    };
    const verifierTab = document.getElementById(verifierTabs[window.location.hash]);
    if (verifierTab && window.bootstrap) {
        bootstrap.Tab.getOrCreateInstance(verifierTab).show();
    }
</script>
@endpush
