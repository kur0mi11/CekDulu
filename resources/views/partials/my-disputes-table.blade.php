<div class="table-responsive">
    <table class="table table-hover my-reports-table align-middle mb-0" role="table" aria-label="Daftar sanggahan">
        <thead role="rowgroup">
            <tr role="row">
                <th scope="col" role="columnheader">Nomor Telepon</th>
                <th scope="col" role="columnheader">Rentang Peretasan</th>
                <th scope="col" role="columnheader">Status</th>
                <th scope="col" role="columnheader">Tanggal</th>
                <th scope="col" role="columnheader">Catatan</th>
                <th scope="col" role="columnheader">Aksi</th>
            </tr>
        </thead>
        <tbody role="rowgroup">
            @foreach($disputes as $dispute)
                @php
                    $noteText = null;
                    if ($dispute->status === 'approved' && $dispute->public_clarification) {
                        $noteText = $dispute->public_clarification;
                    } elseif (in_array($dispute->status, ['need_revision', 'rejected'], true) && $dispute->revision_note) {
                        $noteText = $dispute->revision_note;
                    }
                @endphp
                <tr role="row">
                    <td class="report-phone phone-number fw-semibold" role="cell">{{ $dispute->reported_value }}</td>
                    <td class="report-category text-nowrap" role="cell">
                        {{ $dispute->incident_start_date->format('d M Y') }} – {{ $dispute->incident_end_date->format('d M Y') }}
                    </td>
                    <td class="report-status-cell" role="cell">@include('partials.dispute-status-badge', ['dispute' => $dispute])</td>
                    <td class="report-date text-nowrap" role="cell">{{ $dispute->created_at->format('d M Y') }}</td>
                    <td class="report-comment {{ $noteText ? '' : 'report-comment-empty' }}" role="cell">
                        @if($noteText)
                            {{ Str::limit($noteText, 60) }}
                        @else
                            -
                        @endif
                    </td>
                    <td class="report-actions" role="cell">
                        <div class="d-flex flex-wrap gap-1">
                            <a href="{{ route('disputes.show', $dispute->id) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
