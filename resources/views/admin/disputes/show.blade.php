@extends('layouts.app')

@section('title', 'Tinjau Sanggahan - CekDulu')

@section('content')
<div class="mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">Tinjau Sanggahan #{{ $dispute->id }}</h1>
            <p class="text-muted small mb-0">Periksa data pemulihan dan bukti pendukung, lalu tetapkan keputusan akhir.</p>
        </div>
        <a href="{{ route('admin.index') }}{{ $dispute->status === 'pending_admin_review' ? '#sanggahan-antrean-pane' : '#sanggahan-riwayat-pane' }}"
           class="btn btn-outline-secondary">
            {{ $dispute->status === 'pending_admin_review' ? 'Kembali ke Antrean' : 'Kembali ke Riwayat' }}
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger shadow-sm">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Informasi Sanggahan</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted" style="width: 190px;">Nomor Disanggah</td>
                                <td class="fw-bold fs-5 phone-number">{{ $dispute->reported_value }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Status</td>
                                <td>@include('partials.dispute-status-badge', ['dispute' => $dispute])</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Pengaju</td>
                                <td>{{ $dispute->user->name ?? '-' }} ({{ $dispute->user->email ?? '-' }})</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Diajukan</td>
                                <td>{{ $dispute->created_at->format('d M Y, H:i') }} WIB</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Rentang Peretasan</td>
                                <td>{{ $dispute->incident_start_date->format('d M Y') }} – {{ $dispute->incident_end_date->format('d M Y') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Diperiksa Verifier</td>
                                <td>{{ $dispute->verifier->name ?? '-' }}</td>
                            </tr>
                        </tbody>
                    </table>

                    <hr>
                    <p class="fw-bold mb-2">Kronologi Pemulihan</p>
                    <div class="p-3 bg-light rounded border">{{ $dispute->chronology }}</div>
                </div>
            </div>

            @if ($dispute->status === 'pending_admin_review')
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0">Setujui dan Tampilkan ke Publik</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.disputes.approve', $dispute->id) }}" method="POST"
                              onsubmit="return confirm('Setujui sanggahan ini? Klarifikasi akan tampil di pencarian publik.')">
                            @csrf
                            @method('PATCH')

                            <label for="public_clarification" class="form-label fw-bold">Teks Klarifikasi Publik <span class="text-danger">*</span></label>
                            <textarea name="public_clarification" id="public_clarification" rows="4" maxlength="500"
                                      class="form-control @error('public_clarification') is-invalid @enderror"
                                      placeholder="Contoh: Pemilik sah telah membuktikan peretasan sementara dan nomor kini telah dipulihkan." required>{{ old('public_clarification') }}</textarea>
                            <div class="form-text">Minimal 20 karakter, maksimal 500 karakter. Jangan memuat data pribadi sensitif.</div>
                            @error('public_clarification')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <button type="submit" class="btn btn-success mt-3">Setujui Klarifikasi</button>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-danger text-white">
                        <h5 class="mb-0">Tolak Sanggahan</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('admin.disputes.reject', $dispute->id) }}" method="POST"
                              onsubmit="return confirm('Tolak sanggahan ini?')">
                            @csrf
                            @method('PATCH')

                            <label for="rejection_reason" class="form-label fw-bold">Alasan Penolakan <span class="text-danger">*</span></label>
                            <textarea name="rejection_reason" id="rejection_reason" rows="3" maxlength="1000"
                                      class="form-control @error('rejection_reason') is-invalid @enderror"
                                      placeholder="Jelaskan alasan sanggahan tidak dapat disetujui." required>{{ old('rejection_reason') }}</textarea>
                            <div class="form-text">Minimal 10 karakter. Alasan ini dapat dilihat oleh pengaju.</div>
                            @error('rejection_reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror

                            <button type="submit" class="btn btn-outline-danger mt-3">Tolak Sanggahan</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-bold">Keputusan Akhir</h5>
                    </div>
                    <div class="card-body">
                        <p class="mb-2"><strong>Diputuskan oleh:</strong> {{ $dispute->admin->name ?? '-' }}</p>
                        <p class="mb-3"><strong>Tanggal:</strong> {{ ($dispute->approved_at ?? $dispute->updated_at)->format('d M Y, H:i') }} WIB</p>

                        @if($dispute->status === 'approved')
                            <p class="fw-bold mb-1">Klarifikasi yang tampil di publik</p>
                            <div class="p-3 bg-light rounded border">{{ $dispute->public_clarification ?? '-' }}</div>
                        @else
                            <p class="fw-bold mb-1">Alasan Penolakan</p>
                            <div class="p-3 bg-light rounded border">{{ $dispute->revision_note ?? '-' }}</div>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white d-flex align-items-center gap-2">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <h5 class="mb-0">Bukti Pendukung</h5>
                </div>
                <div class="card-body text-center">
                    @if($dispute->evidence_file)
                        @php $ext = strtolower(pathinfo($dispute->evidence_file, PATHINFO_EXTENSION)); @endphp

                        @if(in_array($ext, ['jpg', 'jpeg', 'png']))
                            <img src="{{ route('admin.disputes.evidence', $dispute->id) }}" alt="Bukti sanggahan" class="img-fluid rounded border mb-3">
                        @else
                            <p class="text-muted small">Bukti berupa file PDF.</p>
                        @endif

                        <a href="{{ route('admin.disputes.evidence', $dispute->id) }}" target="_blank" class="btn btn-outline-primary btn-sm w-100">Buka File Bukti</a>
                        <p class="text-muted small mt-2 mb-0">File bersifat privat dan hanya dapat dibuka oleh petugas berwenang.</p>
                    @else
                        <p class="text-muted mb-0">Tidak ada file bukti.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
