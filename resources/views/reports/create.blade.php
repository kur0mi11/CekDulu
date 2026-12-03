@extends('layouts.app')

@section('title', 'Buat Laporan Baru - CekDulu')

@section('content')
<section class="report-form-page" aria-labelledby="report-title">
    <header class="mb-4">
        <h1 class="page-title mb-1" id="report-title">Buat Laporan</h1>
        <p class="text-muted mb-0">Laporkan nomor telepon yang terindikasi penipuan.</p>
    </header>

    <div class="card shadow-sm">
        <div class="card-body">
            <form action="{{ route('reports.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="mb-3">
                    <label for="reported_value" class="form-label fw-bold">Nomor Telepon <span class="text-danger">*</span></label>
                    <input type="text" class="form-control @error('reported_value') is-invalid @enderror"
                        id="reported_value" name="reported_value" value="{{ old('reported_value') }}"
                        placeholder="Contoh: 081234567890" inputmode="tel" maxlength="30"
                        aria-describedby="phone-hint" data-phone-input="#phone-hint" required>
                    @error('reported_value')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div id="phone-hint" class="form-text">Bisa ditulis 0812..., +62812..., atau 62812...</div>
                </div>

                <div class="mb-3">
                    <label for="category_id" class="form-label fw-bold">Kategori Penipuan <span class="text-danger">*</span></label>
                    <select class="form-select @error('category_id') is-invalid @enderror" id="category_id" name="category_id" required>
                        <option value="" selected disabled>-- Pilih Kategori --</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                    @if($categories->isEmpty())
                        <div class="form-text">Belum ada kategori aktif. Laporan belum dapat dikirim.</div>
                    @endif
                    @error('category_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="chronology" class="form-label fw-bold">Kronologi Kejadian <span class="text-danger">*</span></label>
                    <textarea class="form-control @error('chronology') is-invalid @enderror" id="chronology" name="chronology" rows="4" placeholder="Ceritakan secara singkat bagaimana penipuan terjadi..." required>{{ old('chronology') }}</textarea>
                    @error('chronology')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-4">
                    <label for="evidence_file" class="form-label fw-bold">Bukti Pendukung <span class="text-danger">*</span></label>
                    <input type="file" class="form-control @error('evidence_file') is-invalid @enderror" id="evidence_file" name="evidence_file" accept=".jpg,.jpeg,.png,.pdf" aria-describedby="evidence-hint" required>
                    <div class="form-text" id="evidence-hint">JPG, PNG, atau PDF hingga 2 MB. Bukti disimpan secara privat.</div>
                    @error('evidence_file')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-actions">
                    <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary" @disabled($categories->isEmpty())>Kirim Laporan</button>
                </div>
            </form>
        </div>
    </div>
</section>

@push('scripts')
    @include('partials.phone-input-script')
@endpush
@endsection
