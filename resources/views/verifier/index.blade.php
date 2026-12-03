@extends('layouts.app')

@section('title', 'Pemeriksaan Laporan - CekDulu')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-0">Pemeriksaan Laporan</h3>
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
                <button class="nav-link active" id="antrean-tab" data-bs-toggle="tab" data-bs-target="#antrean-pane" type="button" role="tab">
                    Antrean Pemeriksaan <span class="badge bg-primary ms-1">{{ $antrean->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="riwayat-tab" data-bs-toggle="tab" data-bs-target="#riwayat-pane" type="button" role="tab">
                    Riwayat Pemeriksaan <span class="badge bg-secondary ms-1">{{ $riwayat->count() }}</span>
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-0">
        <div class="tab-content">

            <div class="tab-pane fade show active" id="antrean-pane" role="tabpanel">
                @if($antrean->isEmpty())
                    <div class="text-center text-muted py-5">
                        {{ request('search') ? 'Tidak ada laporan di antrean yang cocok dengan pencarian.' : 'Tidak ada laporan yang menunggu diperiksa.' }}
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Waktu Masuk</th>
                                    <th>Pelapor</th>
                                    <th>Nomor Telepon</th>
                                    <th>Kategori</th>
                                    <th>Keterangan</th>
                                    <th class="pe-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($antrean as $laporan)
                                    <tr>
                                        <td class="ps-4 text-nowrap">{{ $laporan->created_at->format('d M Y, H:i') }} WIB</td>
                                        <td>{{ $laporan->user->name ?? '-' }}</td>
                                        <td class="fw-bold">{{ $laporan->reported_value }}</td>
                                        <td>{{ $laporan->category->name ?? '-' }}</td>
                                        <td>
                                            @if($laporan->revision_note)
                                                <span class="badge bg-info text-dark">Dikirim ulang setelah revisi</span>
                                            @else
                                                <span class="badge bg-warning text-dark">Laporan baru</span>
                                            @endif
                                        </td>
                                        <td class="pe-4 text-center">
                                            <a href="{{ route('verifier.reports.show', $laporan->id) }}" class="btn btn-sm btn-primary">Periksa</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="tab-pane fade" id="riwayat-pane" role="tabpanel">
                @if($riwayat->isEmpty())
                    <div class="text-center text-muted py-5">
                        {{ request('search') ? 'Tidak ada riwayat yang cocok dengan pencarian.' : 'Anda belum memeriksa laporan apa pun.' }}
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Terakhir Diperbarui</th>
                                    <th>Pelapor</th>
                                    <th>Nomor Telepon</th>
                                    <th>Kategori</th>
                                    <th>Status</th>
                                    <th class="pe-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($riwayat as $laporan)
                                    <tr>
                                        <td class="ps-4 text-nowrap">{{ $laporan->updated_at->format('d M Y, H:i') }} WIB</td>
                                        <td>{{ $laporan->user->name ?? '-' }}</td>
                                        <td class="fw-bold">{{ $laporan->reported_value }}</td>
                                        <td>{{ $laporan->category->name ?? '-' }}</td>
                                        <td>@include('partials.status-badge', ['report' => $laporan])</td>
                                        <td class="pe-4 text-center">
                                            <a href="{{ route('verifier.reports.show', $laporan->id) }}" class="btn btn-sm btn-outline-secondary">Lihat Detail</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var hash = window.location.hash;
        if (hash) {
            var button = document.querySelector('button[data-bs-target="' + hash + '"]');
            if (button) {
                new bootstrap.Tab(button).show();
            }
        }
    });
</script>
@endsection