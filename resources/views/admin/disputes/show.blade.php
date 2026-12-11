@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Moderasi Sanggahan #{{ $dispute->id }}</h4>
        <a href="{{ route('admin.disputes.index') }}" class="btn btn-outline-secondary btn-sm">Kembali ke Antrean</a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Nomor Disanggah</dt>
                <dd class="col-sm-9 fw-bold">{{ $dispute->reported_value }}</dd>

                <dt class="col-sm-3">Status</dt>
                <dd class="col-sm-9">
                    <span class="badge bg-primary">
                        {{ \App\Models\NumberDispute::STATUS_LABELS[$dispute->status] ?? $dispute->status }}
                    </span>
                </dd>

                <dt class="col-sm-3">Rentang Peretasan</dt>
                <dd class="col-sm-9">
                    {{ $dispute->incident_start_date->format('d M Y') }} s/d {{ $dispute->incident_end_date->format('d M Y') }}
                </dd>

                <dt class="col-sm-3">Kronologi Pemulihan</dt>
                <dd class="col-sm-9">{{ $dispute->chronology }}</dd>

                <dt class="col-sm-3">Bukti Pendukung</dt>
                <dd class="col-sm-9">
                    <a href="{{ route('admin.disputes.evidence', $dispute->id) }}" target="_blank" class="btn btn-sm btn-outline-primary">
                        Lihat File Bukti
                    </a>
                </dd>
            </dl>
        </div>
    </div>

    @if ($dispute->status === 'pending_admin_review')
        <div class="row g-3">
            <div class="col-md-6">
                <div class="card border-success h-100">
                    <div class="card-header bg-success text-white fw-bold">Setujui & Tampilkan ke Publik</div>
                    <div class="card-body">
                        <form action="{{ route('admin.disputes.approve', $dispute->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <div class="mb-3">
                                <label class="form-label">Teks Klarifikasi Publik (20-500 karakter)</label>
                                <textarea name="public_clarification" rows="4" class="form-control @error('public_clarification') is-invalid @enderror" required>{{ old('public_clarification') }}</textarea>
                                @error('public_clarification')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-success">Setujui Klarifikasi</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card border-danger h-100">
                    <div class="card-header bg-danger text-white fw-bold">Tolak Sanggahan</div>
                    <div class="card-body">
                        <form action="{{ route('admin.disputes.reject', $dispute->id) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <div class="mb-3">
                                <label class="form-label">Alasan Penolakan (min. 10 karakter)</label>
                                <textarea name="rejection_reason" rows="4" class="form-control @error('rejection_reason') is-invalid @enderror" required>{{ old('rejection_reason') }}</textarea>
                                @error('rejection_reason')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <button type="submit" class="btn btn-danger">Tolak Sanggahan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection