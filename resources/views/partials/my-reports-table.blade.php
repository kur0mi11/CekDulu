<div class="table-responsive">
    <table class="table table-hover my-reports-table align-middle mb-0" role="table" aria-label="Daftar laporan">
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col" role="columnheader">Nomor Telepon</th>
                <th scope="col" role="columnheader">Kategori</th>
                <th scope="col" role="columnheader">Status</th>
                <th scope="col" role="columnheader">Tanggal</th>
                <th scope="col" role="columnheader">Catatan</th>
                <th scope="col" role="columnheader">Aksi</th>
            </tr>
        </thead>
        <tbody role="rowgroup">
            @foreach($reports as $report)
                @php $hasNote = in_array($report->status, ['need_revision', 'rejected']) && $report->revision_note; @endphp
                <tr role="row">
                    <td class="report-phone phone-number fw-semibold" role="cell">{{ $report->reported_value }}</td>
                    <td class="report-category" role="cell">{{ $report->category->name ?? '-' }}</td>
                    <td class="report-status-cell" role="cell">@include('partials.status-badge', ['report' => $report])</td>
                    <td class="report-date text-nowrap" role="cell">{{ $report->created_at->format('d M Y') }}</td>
                    <td class="report-comment {{ $hasNote ? '' : 'report-comment-empty' }}" role="cell">
                        @if($hasNote)
                            {{ Str::limit($report->revision_note, 60) }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="report-actions" role="cell">
                        <div class="d-flex flex-wrap gap-1">
                            <a href="{{ route('reports.show', $report->id) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                            @if($report->status === 'need_revision')
                                <a href="{{ route('reports.edit', $report->id) }}" class="btn btn-sm btn-outline-danger">Revisi</a>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
