@extends('layouts.app')

@section('title', 'Ajukan Klarifikasi - CekDulu')

@section('content')
<section class="mx-auto" style="max-width: 720px;">
    <h1 class="h3 mb-2">Ajukan Klarifikasi Nomor</h1>
    <p class="text-muted mb-4">
        Gunakan formulir ini jika nomor Anda pernah diretas dan sudah berhasil dipulihkan.
    </p>

    <form action="{{ route('disputes.store') }}" method="POST" enctype="multipart/form-data" class="card">
        @csrf
        <div class="card-body d-grid gap-3">
            <div>
                <label for="reported_value" class="form-label">Nomor Telepon</label>
                <input type="tel" id="reported_value" name="reported_value"
                       class="form-control @error('reported_value') is-invalid @enderror"
                       value="{{ old('reported_value', $nomor) }}" maxlength="30" required>
                @error('reported_value')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="incident_start_date" class="form-label">Tanggal Mulai Diretas</label>
                    <input type="date" id="incident_start_date" name="incident_start_date"
                           class="form-control @error('incident_start_date') is-invalid @enderror"
                           value="{{ old('incident_start_date') }}" max="{{ now()->toDateString() }}" required>
                    @error('incident_start_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-6">
                    <label for="incident_end_date" class="form-label">Tanggal Selesai / Pulih</label>
                    <input type="date" id="incident_end_date" name="incident_end_date"
                           class="form-control @error('incident_end_date') is-invalid @enderror"
                           value="{{ old('incident_end_date') }}" max="{{ now()->toDateString() }}" required>
                    @error('incident_end_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div>
                <label for="chronology" class="form-label">Kronologi Peretasan & Pemulihan</label>
                <textarea id="chronology" name="chronology" rows="4"
                          class="form-control @error('chronology') is-invalid @enderror"
                          placeholder="Jelaskan kapan dan bagaimana nomor diretas serta proses pemulihannya (min. 30 karakter)."
                          required>{{ old('chronology') }}</textarea>
                @error('chronology')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div>
                <label for="evidence_file" class="form-label">Bukti Pendukung (JPG/PNG/PDF, maks. 2 MB)</label>
                <input type="file" id="evidence_file" name="evidence_file"
                       class="form-control @error('evidence_file') is-invalid @enderror"
                       accept=".jpg,.jpeg,.png,.pdf" required>
                @error('evidence_file')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="d-flex justify-content-end gap-2 pt-2">
                <a href="{{ url('/') }}" class="btn btn-outline-secondary">Batal</a>
                <button type="submit" class="btn btn-primary">Kirim Sanggahan</button>
            </div>
        </div>
    </form>
</section>
@endsection