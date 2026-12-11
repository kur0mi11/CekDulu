@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Pemeriksaan Sanggahan #{{ $dispute->id }}</h4>
        <a href="{{ route('verifier.disputes.index') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Antrean</a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Nomor Disanggah</dt>
                <dd class="col-sm-9 fw-bold">{{ $dispute->reported_value }}</dd>

                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9">
                    <span class="badge bg-warning text-dark">
                        {{ \App\Models\NumberDispute::STATUS_LABELS[$dispute->status] ?? $dispute->status }}
                    </span>
                </dd>

                <dt class="col-sm-3">Rentang Peretasan</dt>
                <dd class="col-sm-9">
                    {{ $dispute->incident_start_date->format('d M Y') }} s/d {{ $dispute->incident_end_date->format('d M Y') }}
                </dd>

                <dt class="col-sm-3">Kepemilikan WA</dt>
                <dd class="col-sm-9">
                    {{ $dispute->ownership_verified_at ? 'Terverifikasi pada ' . $dispute->ownership_verified_at->format('d M Y H:i') : 'Belum terverifikasi' }}
                </dd>

                <dt class="col-sm-3">Kronologi Pemulihan</dt>
                <dd class="col-sm-9">{{ $dispute->chronology }}</dd>

                <dt class="col-sm-3">Bukti Pendukung</dt>
                <dd class="col-sm-9">
                    <a href="{{ route('verifier.disputes.evidence', $dispute->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                        Lihat File Bukti
                    </a>
                </dd>
            </dl>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($dispute->status === 'waiting_ownership')
        <div class="card border-info mb-4">
            <div class="card-header bg-info text-dark fw-bold">Verifikasi Kepemilikan Nomor</div>
            <div class="card-body">
                <p class="mb-3">
                    Pastikan pengaju telah mengirim kode <strong>{{ $dispute->verification_code }}</strong>
                    dari nomor <strong>{{ $dispute->reported_value }}</strong> ke WhatsApp resmi CekDulu.
                </p>
                <form action="{{ route('verifier.disputes.confirmOwnership', $dispute->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-success">
                        Konfirmasi Kepemilikan Nomor
                    </button>
                </form>
            </div>
        </div>
    @endif

    @if ($dispute->status === 'pending')
        <div class="card">
            <div class="card-header fw-bold">Keputusan Verifier</div>
            <div class="card-body">
                <form action="{{ route('verifier.disputes.updateStatus', $dispute->id) }}" method="POST">
                    @csrf
                    @method('PATCH')

                    <div class="mb-3">
                        <label class="form-label">Tindakan</label>
                        <select name="status" class="form-select" required>
                            <option value="pending_admin_review">Teruskan ke Admin (Bukti Valid)</option>
                            <option value="need_revision">Minta Revisi ke Pengaju</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Catatan Revisi (wajib jika memilih Minta Revisi, min. 10 karakter)</label>
                        <textarea name="revision_note" rows="3" class="form-control @error('revision_note') is-invalid @enderror">{{ old('revision_note') }}</textarea>
                        @error('revision_note')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">Simpan Keputusan</button>
                </form>
            </div>
        </div>
    @endif
</div>
@endsection