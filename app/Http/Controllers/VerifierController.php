<?php

namespace App\Http\Controllers;

use App\Models\NumberDispute;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportReadyForModerationNotification;
use App\Notifications\ReportStatusChanged;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class VerifierController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $antrean = Report::with(['user', 'category'])
            ->where('status', 'pending')
            ->when($search !== '', fn ($query) => $this->applySearch($query, $search))
            ->oldest()
            ->orderBy('id')
            ->paginate(10, ['*'], 'antrean_page')
            ->withQueryString()
            ->fragment('antrean-pane');

        $riwayat = Report::with(['user', 'category'])
            ->where('verifier_id', auth()->id())
            ->where('status', '!=', 'pending')
            ->when($search !== '', fn ($query) => $this->applySearch($query, $search))
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'riwayat_page')
            ->withQueryString()
            ->fragment('riwayat-pane');

        $activeTab = $request->has('riwayat_page') && ! $request->has('antrean_page')
            ? 'riwayat'
            : 'antrean';

        $disputeQueueStatuses = ['waiting_ownership', 'pending'];
        $disputeSearch = trim((string) $request->input('dispute_search', $search));

        $disputeAntrean = NumberDispute::with('user')
            ->whereIn('status', $disputeQueueStatuses)
            ->when($disputeSearch !== '', fn ($query) => $this->applySearch($query, $disputeSearch))
            ->oldest()
            ->orderBy('id')
            ->paginate(10, ['*'], 'dispute_antrean_page')
            ->withQueryString()
            ->fragment('sanggahan-antrean-pane');

        $disputeRiwayat = NumberDispute::with('user')
            ->where('verifier_id', auth()->id())
            ->whereNotIn('status', $disputeQueueStatuses)
            ->when($disputeSearch !== '', fn ($query) => $this->applySearch($query, $disputeSearch))
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'dispute_riwayat_page')
            ->withQueryString()
            ->fragment('sanggahan-riwayat-pane');

        $activeDisputeTab = $request->has('dispute_riwayat_page') && ! $request->has('dispute_antrean_page')
            ? 'riwayat'
            : 'antrean';

        return view('verifier.index', compact(
            'antrean',
            'riwayat',
            'activeTab',
            'disputeAntrean',
            'disputeRiwayat',
            'activeDisputeTab',
        ));
    }

    public function show($id)
    {
        $report = Report::with(['user', 'category'])->findOrFail($id);

        $this->ensureAccessible($report);

        return view('verifier.show', compact('report'));
    }

    public function updateStatus(Request $request, $id)
    {
        $report = Report::where('status', 'pending')->findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:pending_admin_review,need_revision',
            'revision_note' => 'required_if:status,need_revision|nullable|string|min:10|max:1000',
        ], [
            'status.required' => 'Pilih tindak lanjut pemeriksaan.',
            'status.in' => 'Tindak lanjut tidak valid. Verifier hanya dapat meneruskan ke Admin atau meminta revisi.',
            'revision_note.required_if' => 'Catatan revisi wajib diisi saat meminta perbaikan.',
            'revision_note.min' => 'Catatan revisi minimal 10 karakter.',
            'revision_note.max' => 'Catatan revisi maksimal 1000 karakter.',
        ]);

        $needsRevision = $validated['status'] === 'need_revision';

        $report->update([
            'status' => $validated['status'],
            'revision_note' => $needsRevision ? $validated['revision_note'] : null,
            'verifier_id' => auth()->id(),
        ]);

        $report->user?->notify(new ReportStatusChanged($report, $report->status, $report->revision_note));

        if (! $needsRevision) {
            $admins = User::whereHas('role', fn ($query) => $query->where('name', 'Admin'))->get();

            if ($admins->isNotEmpty()) {
                Notification::send($admins, new ReportReadyForModerationNotification($report));
            }
        }

        $message = $needsRevision
            ? 'Laporan dikembalikan kepada pelapor untuk diperbaiki.'
            : 'Laporan diteruskan ke Admin untuk peninjauan akhir.';

        return redirect()->route('verifier.index')->with('success', $message);
    }

    public function showEvidence($id)
    {
        $report = Report::findOrFail($id);

        $this->ensureAccessible($report);

        abort_unless(
            $report->evidence_file && Storage::disk('local')->exists($report->evidence_file),
            404,
            'File bukti tidak ditemukan di server.'
        );

        return Storage::disk('local')->response($report->evidence_file);
    }

    private function ensureAccessible(Report $report): void
    {
        abort_unless(
            $report->status === 'pending' || (int) $report->verifier_id === (int) auth()->id(),
            403,
            'Anda tidak memiliki akses ke laporan ini.'
        );
    }

    private function applySearch($query, string $search)
    {
        $term = '%' . mb_strtolower($search) . '%';

        return $query->where(function ($inner) use ($term) {
            $inner->whereRaw('LOWER(reported_value) LIKE ?', [$term])
                ->orWhereHas('user', fn ($user) => $user->whereRaw('LOWER(name) LIKE ?', [$term]));
        });
    }
}