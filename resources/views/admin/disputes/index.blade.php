@extends('layouts.app')

@section('content')
<div class="container py-4">
    <h4 class="mb-3">Moderasi Sanggahan Nomor</h4>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nomor</th>
                        <th>Rentang Peretasan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($disputes as $dispute)
                        <tr>
                            <td>{{ $dispute->id }}</td>
                            <td class="fw-bold">{{ $dispute->reported_value }}</td>
                            <td>{{ $dispute->incident_start_date->format('d M Y') }} - {{ $dispute->incident_end_date->format('d M Y') }}</td>
                            <td><span class="badge bg-primary">{{ \App\Models\NumberDispute::STATUS_LABELS[$dispute->status] ?? $dispute->status }}</span></td>
                            <td>
                                <a href="{{ route('admin.disputes.show', $dispute->id) }}" class="btn btn-sm btn-primary">Tinjau</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Tidak ada sanggahan yang menunggu moderasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $disputes->links() }}</div>
</div>
@endsection