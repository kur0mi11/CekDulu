@extends('layouts.app')

@section('title', 'Detail Sanggahan - CekDulu')

@section('content')
<section class="mx-auto" style="max-width: 720px;">
    <h1 class="h3 mb-3">Detail Sanggahan</h1>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($dispute->status === 'waiting_ownership')
        @php
            $waNumber = config('services.whatsapp.official_number');
            $templateChat = "Halo CekDulu, saya pemilik sah nomor {$dispute->reported_value} ingin mengonfirmasi pengajuan klarifikasi dengan kode verifikasi: {$dispute->verification_code}";
            $waUrl = "https://wa.me/{$waNumber}?text=" . urlencode($templateChat);
        @endphp

        <div class="alert alert-info">
            <h6 class="fw-bold mb-2">Langkah Verifikasi Kepemilikan Nomor</h6>
            <p class="mb-2">
                Klik tombol di bawah dari perangkat yang menggunakan nomor <strong>{{ $dispute->reported_value }}</strong>
                sebelum <strong>{{ $dispute->code_expires_at->format('H:i') }} WIB</strong>:
            </p>
            <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="btn btn-success">
                Kirim Kode Verifikasi via WhatsApp ({{ $dispute->verification_code }})
            </a>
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