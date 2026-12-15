@extends('layouts.app')

@section('title', 'Detail Pemeriksaan Sanggahan - CekDulu')

@section('content')
<div class="mb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="page-title mb-1">Pemeriksaan Sanggahan #{{ $dispute->id }}</h1>
            <p class="text-muted small mb-0">Verifikasi kepemilikan nomor dan periksa bukti pemulihan pengaju.</p>
        </div>
        <a href="{{ route('verifier.index') }}{{ in_array($dispute->status, ['waiting_ownership', 'pending'], true) ? '#sanggahan-antrean-pane' : '#sanggahan-riwayat-pane' }}"
           class="btn btn-outline-secondary">
            {{ in_array($dispute->status, ['waiting_ownership', 'pending'], true) ? 'Kembali ke Antrean' : 'Kembali ke Riwayat' }}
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
                                <td>{{ $dispute->user->name ?? '-' }}</td>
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
                                <td class="text-muted">Kepemilikan WA</td>
                                <td>
                                    {{ $dispute->ownership_verified_at ? 'Terverifikasi pada ' . $dispute->ownership_verified_at->format('d M Y, H:i') . ' WIB' : 'Belum terverifikasi' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <hr>
                    <p class="fw-bold mb-2">Kronologi Pemulihan</p>
                    <div class="p-3 bg-light rounded border">{{ $dispute->chronology }}</div>
                </div>
            </div>

            @if ($dispute->status === 'waiting_ownership')
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-bold">Verifikasi Kepemilikan Nomor</h5>
                    </div>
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
            @elseif ($dispute->status === 'pending')
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-bold">Keputusan Verifier</h5>
                    </div>
                    <div class="card-body">
                        <form action="{{ route('verifier.disputes.updateStatus', $dispute->id) }}" method="POST">
                            @csrf
                            @method('PATCH')

                            <div class="mb-3">
                                <label for="disputeStatusSelect" class="form-label fw-bold">Tindakan <span class="text-danger">*</span></label>
                                <select name="status" id="disputeStatusSelect" class="form-select @error('status') is-invalid @enderror" required>
                                    <option value="pending_admin_review" @selected(old('status', 'pending_admin_review') === 'pending_admin_review')>Teruskan ke Admin (Bukti Valid)</option>
                                    <option value="need_revision" @selected(old('status') === 'need_revision')>Minta Revisi ke Pengaju</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="disputeRevisionNote" class="form-label fw-bold">Catatan Revisi</label>
                                <textarea name="revision_note" id="disputeRevisionNote" rows="3" maxlength="1000"
                                          class="form-control @error('revision_note') is-invalid @enderror"
                                          placeholder="Jelaskan bagian yang perlu diperbaiki pengaju.">{{ old('revision_note') }}</textarea>
                                <div class="form-text">Wajib diisi, minimal 10 karakter, jika memilih Minta Revisi.</div>
                                @error('revision_note')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-primary">Simpan Keputusan</button>
                        </form>
                    </div>
                </div>
            @else
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-bold">Status Pemeriksaan</h5>
                    </div>
                    <div class="card-body">
                        @if ($dispute->status === 'need_revision')
                            <div class="alert alert-warning mb-0">
                                <strong>Menunggu perbaikan dari pengaju.</strong>
                                <p class="mb-0 mt-1">{{ $dispute->revision_note }}</p>
                            </div>
                        @elseif ($dispute->status === 'pending_admin_review')
                            <div class="alert alert-info mb-0">
                                Sanggahan sudah diteruskan ke Admin dan menunggu keputusan akhir.
                            </div>
                        @elseif ($dispute->status === 'approved')
                            <div class="alert alert-success mb-0">
                                <strong>Klarifikasi disetujui oleh {{ $dispute->admin->name ?? 'Admin' }}.</strong>
                                @if($dispute->public_clarification)
                                    <p class="mb-0 mt-1">{{ $dispute->public_clarification }}</p>
                                @endif
                            </div>
                        @elseif ($dispute->status === 'rejected')
                            <div class="alert alert-secondary mb-0">
                                <strong>Sanggahan ditolak oleh {{ $dispute->admin->name ?? 'Admin' }}.</strong>
                                @if($dispute->revision_note)
                                    <p class="mb-0 mt-1">{{ $dispute->revision_note }}</p>
                                @endif
                            </div>
                        @else
                            <div class="alert alert-secondary mb-0">
                                Status sanggahan: {{ $dispute->status_label }}.
                            </div>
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
                            <img src="{{ route('verifier.disputes.evidence', $dispute->id) }}" alt="Bukti sanggahan" class="img-fluid rounded border mb-3">
                        @else
                            <p class="text-muted small">Bukti berupa file PDF.</p>
                        @endif

                        <a href="{{ route('verifier.disputes.evidence', $dispute->id) }}" target="_blank" class="btn btn-outline-primary btn-sm w-100">Buka File Bukti</a>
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

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var select = document.getElementById('disputeStatusSelect');
        var note = document.getElementById('disputeRevisionNote');

        if (!select || !note) {
            return;
        }

        function syncNote() {
            if (select.value === 'need_revision') {
                note.setAttribute('required', 'required');
            } else {
                note.removeAttribute('required');
            }
        }

        select.addEventListener('change', syncNote);
        syncNote();
    });
</script>
@endpush
