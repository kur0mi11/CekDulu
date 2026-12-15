@extends('layouts.app')

@section('title', 'Riwayat Laporan - CekDulu')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="page-title mb-1">Riwayat Laporan</h1>
        <p class="text-muted small mb-0">Semua laporan penipuan dan sanggahan nomor yang pernah Anda kirim, dari yang terbaru.</p>
    </div>
    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Kembali ke Dashboard</a>
</div>

<div class="card shadow-sm mb-5">
    <div class="card-header bg-white pt-3 pb-2">
        <ul class="nav nav-pills gap-1 flex-wrap">
            <li class="nav-item">
                <a class="nav-link {{ $status === null ? 'active' : '' }}" href="{{ route('reports.history') }}">
                    Semua <span class="badge text-bg-secondary ms-1">{{ array_sum($counts) }}</span>
                </a>
            </li>
            @foreach(\App\Models\Report::STATUS_LABELS as $key => $label)
                <li class="nav-item">
                    <a class="nav-link {{ $status === $key ? 'active' : '' }}" href="{{ route('reports.history', ['status' => $key]) }}">
                        {{ $label }} <span class="badge text-bg-secondary ms-1">{{ $counts[$key] ?? 0 }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    @if($reports->isEmpty())
        <div class="card-body text-center py-5">
            @if($status)
                <p class="text-muted mb-3">Tidak ada laporan dengan status {{ \App\Models\Report::STATUS_LABELS[$status] }}.</p>
                <a href="{{ route('reports.history') }}" class="btn btn-outline-secondary">Tampilkan Semua</a>
            @else
                <h5 class="fw-bold">Belum ada laporan</h5>
                <p class="text-muted">Mulai dengan mengirim laporan nomor telepon yang Anda curigai sebagai penipuan.</p>
                <a href="{{ route('reports.create') }}" class="btn btn-primary">Buat Laporan Pertama</a>
            @endif
        </div>
    @else
        @include('partials.my-reports-table', ['reports' => $reports])

        @if($reports->hasPages())
            <div class="card-footer bg-white">
                {{ $reports->links() }}
            </div>
        @endif
    @endif
</div>

<section id="riwayat-sanggahan" aria-labelledby="riwayat-sanggahan-title">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="page-title mb-1" id="riwayat-sanggahan-title">Riwayat Sanggahan</h2>
            <p class="text-muted small mb-0">Pengajuan klarifikasi untuk nomor Anda yang pernah tercatat di CekDulu.</p>
        </div>
    </div>

    <div class="card shadow-sm mb-5">
        <div class="card-header bg-white pt-3 pb-2">
            <ul class="nav nav-pills gap-1 flex-wrap">
                <li class="nav-item">
                    <a class="nav-link {{ $disputeStatus === null ? 'active' : '' }}" href="{{ route('reports.history', array_filter(['status' => $status])) }}#riwayat-sanggahan">
                        Semua <span class="badge text-bg-secondary ms-1">{{ array_sum($disputeCounts) }}</span>
                    </a>
                </li>
                @foreach(\App\Models\NumberDispute::STATUS_LABELS as $key => $label)
                    <li class="nav-item">
                        <a class="nav-link {{ $disputeStatus === $key ? 'active' : '' }}" href="{{ route('reports.history', array_filter(['status' => $status, 'dispute_status' => $key])) }}#riwayat-sanggahan">
                            {{ $label }} <span class="badge text-bg-secondary ms-1">{{ $disputeCounts[$key] ?? 0 }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        @if($disputes->isEmpty())
            <div class="card-body text-center py-5">
                @if($disputeStatus)
                    <p class="text-muted mb-3">Tidak ada sanggahan dengan status {{ \App\Models\NumberDispute::STATUS_LABELS[$disputeStatus] }}.</p>
                    <a href="{{ route('reports.history', array_filter(['status' => $status])) }}#riwayat-sanggahan" class="btn btn-outline-secondary">Tampilkan Semua</a>
                @else
                    <h5 class="fw-bold">Belum ada laporan sanggahan</h5>
                    <p class="text-muted">Jika nomor telepon Anda pernah diretas dan tercatat di CekDulu, Anda dapat mengajukan klarifikasi sanggahan.</p>
                    <a href="{{ route('disputes.create') }}" class="btn btn-primary">Ajukan Sanggahan</a>
                @endif
            </div>
        @else
            @include('partials.my-disputes-table', ['disputes' => $disputes])

            @if($disputes->hasPages())
                <div class="card-footer bg-white">
                    {{ $disputes->links() }}
                </div>
            @endif
        @endif
    </div>
</section>
@endsection
