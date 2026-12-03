<div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>Nomor Telepon</th>
                <th>Kategori</th>
                <th>Status</th>
                <th>Catatan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($reports as $report)
                <tr>
                    <td class="text-nowrap">{{ $report->created_at->format('d M Y') }}</td>
                    <td class="fw-semibold">{{ $report->reported_value }}</td>
                    <td>{{ $report->category->name ?? '-' }}</td>
                    <td>@include('partials.status-badge', ['report' => $report])</td>
                    <td>
                        @if(in_array($report->status, ['need_revision', 'rejected']) && $report->revision_note)
                            {{ Str::limit($report->revision_note, 60) }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="text-nowrap">
                        <a href="{{ route('reports.show', $report->id) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        @if($report->status === 'need_revision')
                            <a href="{{ route('reports.edit', $report->id) }}" class="btn btn-sm btn-danger">Revisi</a>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>