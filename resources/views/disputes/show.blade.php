@extends('layouts.app')

@section('title', 'Detail Sanggahan - CekDulu')

@section('content')
<section class="mx-auto" style="max-width: 720px;">
    <h1 class="h3 mb-3">Detail Sanggahan</h1>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if($dispute->status === 'waiting_ownership')
        <div class="alert alert-warning">
            <p class="fw-semibold mb-1">Verifikasi Kepemilikan Nomor</p>
            <p class="mb-1">
                Kirim SMS atau WhatsApp berisi kode <strong class="fs-5">{{ $dispute->verification_code }}</strong>
                dari nomor <strong>{{ $dispute->reported_value }}</strong> ke nomor HP operasional resmi CekDulu.
            </p>
            <p class="small mb-0">
                Berlaku sampai: {{ $dispute->code_expires_at->translatedFormat('d M Y H:i') }} WIB.
            </p>
        </div>
    @endif

    <div class="card">
        <div class="card-body d-grid gap-2">
            <div><strong>Nomor:</strong> {{ $dispute->reported_value }}</div>
            <div>
                <strong>Status:</strong>
                <span class="badge bg-secondary">
                    {{ \App\Models\NumberDispute::STATUS_LABELS[$dispute->status] ?? $dispute->status }}
                </span>
            </div>
            <div>
                <strong>Rentang Peretasan:</strong>
                {{ $dispute->incident_start_date->translatedFormat('d M Y') }} – {{ $dispute->incident_end_date->translatedFormat('d M Y') }}
            </div>
            <div>
                <strong>Kronologi:</strong>
                <p class="mb-0 text-muted">{{ $dispute->chronology }}</p>
            </div>
            @if($dispute->revision_note)
                <div class="alert alert-danger mb-0 mt-2">
                    <strong>Catatan:</strong> {{ $dispute->revision_note }}
                </div>
            @endif
            @if($dispute->public_clarification)
                <div class="alert alert-info mb-0 mt-2">
                    <strong>Klarifikasi Publik:</strong> {{ $dispute->public_clarification }}
                </div>
            @endif
            <div class="pt-2">
                <a href="{{ route('disputes.evidence', $dispute) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                    Lihat Bukti Pendukung
                </a>
            </div>
        </div>
    </div>
</section>
@endsection