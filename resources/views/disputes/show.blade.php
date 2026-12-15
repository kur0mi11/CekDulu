@extends('layouts.app')

@section('title', 'Detail Sanggahan - CekDulu')

@section('content')
<section class="mx-auto mb-5" style="max-width: 720px;">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">Detail Sanggahan</h1>
            <p class="text-muted small mb-0">Pantau proses verifikasi dan keputusan klarifikasi nomor Anda.</p>
        </div>
        <a href="{{ route('reports.history') }}#riwayat-sanggahan" class="btn btn-outline-secondary">Kembali ke Riwayat</a>
    </div>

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

    <div class="card shadow-sm">
        <div class="card-body d-grid gap-3">
            <div>
                <div class="text-muted small">Nomor Telepon</div>
                <div class="fw-bold phone-number fs-5">{{ $dispute->reported_value }}</div>
            </div>
            <div>
                <div class="text-muted small mb-1">Status</div>
                @include('partials.dispute-status-badge', ['dispute' => $dispute])
            </div>
            <div>
                <div class="text-muted small">Tanggal Diajukan</div>
                <div>{{ $dispute->created_at->format('d M Y, H:i') }} WIB</div>
            </div>
            <div>
                <div class="text-muted small">Rentang Peretasan</div>
                <div>{{ $dispute->incident_start_date->translatedFormat('d M Y') }} – {{ $dispute->incident_end_date->translatedFormat('d M Y') }}</div>
            </div>
            <div>
                <div class="text-muted small mb-1">Kronologi</div>
                <div class="p-3 bg-light rounded border">{{ $dispute->chronology }}</div>
            </div>
            @if($dispute->revision_note)
                <div class="alert alert-danger mb-0">
                    <strong>{{ $dispute->status === 'rejected' ? 'Alasan Penolakan:' : 'Catatan Revisi:' }}</strong>
                    <p class="mb-0 mt-1">{{ $dispute->revision_note }}</p>
                </div>
            @endif
            @if($dispute->public_clarification)
                <div class="alert alert-success mb-0">
                    <strong>Klarifikasi Publik:</strong>
                    <p class="mb-0 mt-1">{{ $dispute->public_clarification }}</p>
                </div>
            @endif
            <div class="pt-1">
                <a href="{{ route('disputes.evidence', $dispute) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                    Lihat Bukti Pendukung
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
