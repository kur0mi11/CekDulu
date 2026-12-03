@extends('layouts.app')

@section('title', 'Riwayat Laporan - CekDulu')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h3 class="fw-bold mb-1">Riwayat Laporan</h3>
        <p class="text-muted small mb-0">Semua laporan yang pernah Anda kirim, dari yang terbaru.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Kembali ke Dashboard</a>
        <a href="{{ route('reports.create') }}" class="btn btn-primary">Buat Laporan Baru</a>
    </div>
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
        <div class="card-body">
            @include('partials.my-reports-table', ['reports' => $reports])
        </div>

        @if($reports->hasPages())
            <div class="card-footer bg-white">
                {{ $reports->links() }}
            </div>
        @endif
    @endif
</div>
@endsection