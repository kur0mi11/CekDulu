@extends('layouts.app')

@section('title', 'Cek Nomor - CekDulu')

@section('content')
<section class="lookup-hero" aria-labelledby="lookup-title">
    <h1 id="lookup-title">Cek nomor telepon</h1>
    <p class="lookup-intro">Cari laporan indikasi penipuan yang sudah diperiksa oleh CekDulu.</p>

    <form class="lookup-form" action="{{ url('/') }}" method="GET">
        <label for="lookup-phone" class="form-label">Nomor telepon</label>
        <div class="lookup-controls">
            <input class="form-control {{ $error ? 'is-invalid' : '' }}" type="search" id="lookup-phone" name="nomor"
                   value="{{ $query }}" placeholder="Contoh 081234567890" inputmode="tel" maxlength="30"
                   aria-describedby="{{ $error ? 'phone-hint lookup-error' : 'phone-hint' }}"
                   @if($error) aria-invalid="true" @endif data-phone-input="#phone-hint" required>
            <button class="btn btn-primary" type="submit"><i class="bi bi-search me-2" aria-hidden="true"></i>Cek Nomor</button>
        </div>
        <p id="phone-hint" class="form-text mb-0">Bisa ditulis 0812..., +62812..., atau 62812...</p>
    </form>
</section>

@if($error)
    <div class="alert alert-danger mt-3 mb-0" id="lookup-error" role="alert">{{ $error }}</div>
@elseif($query !== '')
    <section class="mt-4" aria-labelledby="lookup-results-title">
        <h2 class="section-title mb-3" id="lookup-results-title">Hasil Pencarian</h2>

        @if($laporan->isNotEmpty())
            <div class="lookup-results">
                <div>
                    @if($klarifikasi)
                        <div class="alert alert-info d-flex align-items-start gap-2 mb-3">
                            <i class="bi bi-shield-check flex-shrink-0" aria-hidden="true"></i>
                            <div>
                                <p class="fw-semibold mb-1">
                                    Riwayat Laporan — Terverifikasi Pernah Diretas & Dipulihkan ({{ $klarifikasi['dipulihkan'] }})
                                </p>
                                <p class="phone-number small mb-2">{{ $normalized }}</p>
                                <p class="small mb-0">{{ $klarifikasi['ringkasan'] }}</p>
                            </div>
                        </div>
                    @else
                        <div class="alert alert-warning d-flex align-items-start gap-2 mb-3">
                            <i class="bi bi-exclamation-triangle flex-shrink-0" aria-hidden="true"></i>
                            <div>
                                <p class="fw-semibold mb-0">Ada {{ $laporan->count() }} laporan terverifikasi</p>
                                <p class="phone-number small mb-0">{{ $normalized }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="d-grid gap-2">
                        @foreach($laporan as $item)
                            <article class="card">
                                <div class="card-body">
                                    <h3 class="lookup-category mb-1">{{ $item['kategori'] }}</h3>
                                    <p class="text-muted text-break mb-0">{{ $item['ringkasan'] }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>

                <aside class="lookup-note" aria-labelledby="lookup-note-title">
                    <h3 id="lookup-note-title">Arti “terverifikasi”</h3>
                    <p class="text-muted mb-0">
                        Status terverifikasi berarti laporan lolos pemeriksaan internal CekDulu.
                        Ini bukan putusan hukum dan tidak membuktikan identitas pemilik nomor.
                    </p>

                    @if(! $klarifikasi)
                        <hr class="my-3">
                        <h4 class="h6 mb-1">Ini nomor Anda?</h4>
                        <p class="text-muted small mb-2">
                            Jika nomor ini pernah diretas dan sudah dipulihkan, Anda dapat mengajukan klarifikasi resmi.
                        </p>
                        <a href="{{ route('disputes.create', ['nomor' => $normalized]) }}" class="btn btn-sm btn-outline-primary">
                            Ajukan Klarifikasi
                        </a>
                    @endif
                </aside>
            </div>
        @else
            <div class="alert alert-info d-flex align-items-start gap-2 mb-0">
                <i class="bi bi-info-circle flex-shrink-0" aria-hidden="true"></i>
                <span>Belum ditemukan laporan terverifikasi untuk nomor ini.</span>
            </div>
        @endif
    </section>
@endif

@push('scripts')
    @include('partials.phone-input-script')
@endpush
@endsection