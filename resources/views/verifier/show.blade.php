@extends('layouts.app')

@section('title', 'Detail Pemeriksaan - CekDulu')

@section('content')
<div class="mb-5">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="page-title mb-0">Detail Pemeriksaan</h1>
            <p class="text-muted small mb-0">Periksa kronologi dan bukti, lalu tentukan tindak lanjut laporan.</p>
        </div>
        <a href="{{ route('verifier.index') }}" class="btn btn-outline-secondary">Kembali ke Antrean</a>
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
                    <h5 class="mb-0">Informasi Laporan</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted" style="width: 170px;">Nomor Telepon</td>
                                <td class="fw-bold fs-5">{{ $report->reported_value }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Kategori</td>
                                <td>{{ $report->category->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Status</td>
                                <td>@include('partials.status-badge', ['report' => $report])</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Pelapor</td>
                                <td>{{ $report->user->name ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Dikirim</td>
                                <td>{{ $report->created_at->format('d M Y, H:i') }} WIB</td>
                            </tr>
                        </tbody>
                    </table>

                    <hr>
                    <p class="fw-bold mb-2">Kronologi dari Pelapor</p>
                    <div class="p-3 bg-light rounded border">{{ $report->chronology }}</div>

                    @if($report->status === 'pending' && $report->revision_note)
                        <div class="alert alert-warning mt-4 mb-0">
                            <strong>Catatan revisi sebelumnya</strong>
                            <p class="mb-1">{{ $report->revision_note }}</p>
                            <p class="small text-muted mb-0">Laporan ini sudah diperbaiki pelapor dan dikirim ulang untuk diperiksa.</p>
                        </div>
                    @endif
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-white">
                    <h5 class="mb-0 fw-bold">Tindak Lanjut Pemeriksaan</h5>
                </div>
                <div class="card-body">
                    @if($report->status === 'pending')
                        <form action="{{ route('verifier.reports.update', $report->id) }}" method="POST">
                            @csrf
                            @method('PATCH')

                            <div class="mb-3">
                                <label for="statusSelect" class="form-label fw-bold">Tindak Lanjut <span class="text-danger">*</span></label>
                                <select name="status" id="statusSelect" class="form-select @error('status') is-invalid @enderror" required>
                                    <option value="" disabled {{ old('status') ? '' : 'selected' }}>Pilih tindak lanjut</option>
                                    <option value="pending_admin_review" {{ old('status') === 'pending_admin_review' ? 'selected' : '' }}>Teruskan ke Admin (informasi dan bukti memadai)</option>
                                    <option value="need_revision" {{ old('status') === 'need_revision' ? 'selected' : '' }}>Kembalikan ke pelapor untuk revisi</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="revisionNote" class="form-label fw-bold">Catatan Revisi</label>
                                <textarea name="revision_note" id="revisionNote" rows="4" maxlength="1000"
                                          class="form-control @error('revision_note') is-invalid @enderror"
                                          placeholder="Jelaskan bagian yang perlu diperbaiki pelapor.">{{ old('revision_note') }}</textarea>
                                <div class="form-text">Wajib diisi, minimal 10 karakter, jika memilih revisi. Catatan ini dapat dibaca pelapor.</div>
                                @error('revision_note')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-primary">Simpan Tindak Lanjut</button>
                        </form>
                    @elseif($report->status === 'need_revision')
                        <div class="alert alert-warning mb-0">
                            <strong>Menunggu perbaikan dari pelapor.</strong>
                            <p class="mb-0">{{ $report->revision_note }}</p>
                        </div>
                    @elseif($report->status === 'pending_admin_review')
                        <div class="alert alert-info mb-0">Laporan sudah diteruskan ke Admin dan menunggu keputusan akhir.</div>
                    @else
                        <div class="alert alert-secondary mb-0">Admin sudah menetapkan keputusan akhir untuk laporan ini: {{ $report->status_label }}.</div>
                    @endif
                </div>
            </div>

        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-header bg-secondary text-white d-flex align-items-center gap-2">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <h5 class="mb-0">Bukti Lampiran</h5>
                </div>
                <div class="card-body text-center">
                    @if($report->evidence_file)
                        @php $ext = strtolower(pathinfo($report->evidence_file, PATHINFO_EXTENSION)); @endphp

                        @if(in_array($ext, ['jpg', 'jpeg', 'png']))
                            <img src="{{ route('verifier.reports.evidence', $report->id) }}" alt="Bukti laporan" class="img-fluid rounded border mb-3">
                        @else
                            <p class="text-muted small">Bukti berupa file PDF.</p>
                        @endif

                        <a href="{{ route('verifier.reports.evidence', $report->id) }}" target="_blank" class="btn btn-outline-primary btn-sm w-100">Buka File Bukti</a>
                        <p class="text-muted small mt-2 mb-0">File bersifat privat dan hanya dapat dibuka oleh petugas berwenang.</p>
                    @else
                        <p class="text-muted mb-0">Tidak ada file bukti.</p>
                    @endif
                </div>
            </div>
        </div>

    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var select = document.getElementById('statusSelect');
        var note = document.getElementById('revisionNote');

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
@endsection
