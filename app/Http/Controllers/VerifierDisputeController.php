<?php

namespace App\Http\Controllers;

use App\Models\NumberDispute;
use App\Models\User;
use App\Notifications\DisputeStatusChangedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class VerifierDisputeController extends Controller
{
    private const QUEUE_STATUSES = ['waiting_ownership', 'pending'];

    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $antrean = NumberDispute::with('user')
            ->whereIn('status', self::QUEUE_STATUSES)
            ->when($search !== '', fn ($query) => $this->applySearch($query, $search))
            ->oldest()
            ->orderBy('id')
            ->paginate(10, ['*'], 'antrean_page')
            ->withQueryString()
            ->fragment('antrean-pane');

        $riwayat = NumberDispute::with('user')
            ->where('verifier_id', auth()->id())
            ->whereNotIn('status', self::QUEUE_STATUSES)
            ->when($search !== '', fn ($query) => $this->applySearch($query, $search))
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'riwayat_page')
            ->withQueryString()
            ->fragment('riwayat-pane');

        $activeTab = $request->has('riwayat_page') && ! $request->has('antrean_page')
            ? 'riwayat'
            : 'antrean';

        return view('verifier.disputes.index', compact('antrean', 'riwayat', 'activeTab'));
    }

    public function show(NumberDispute $dispute)
    {
        $this->ensureAccessible($dispute);

        $dispute->load(['user', 'verifier', 'admin']);

        return view('verifier.disputes.show', compact('dispute'));
    }

    public function evidence(NumberDispute $dispute)
    {
        $this->ensureAccessible($dispute);

        abort_unless(
            $dispute->evidence_file && Storage::disk('local')->exists($dispute->evidence_file),
            404,
            'File bukti tidak ditemukan di server.'
        );

        return Storage::disk('local')->response($dispute->evidence_file);
    }

    public function updateStatus(Request $request, string $id)
    {
        $dispute = NumberDispute::where('status', 'pending')->findOrFail($id);

        $validated = $request->validate([
            'status'        => 'required|in:pending_admin_review,need_revision',
            'revision_note' => 'required_if:status,need_revision|nullable|string|min:10|max:1000',
        ]);

        $needsRevision = $validated['status'] === 'need_revision';

        $dispute->update([
            'status'        => $validated['status'],
            'revision_note' => $needsRevision ? $validated['revision_note'] : null,
            'verifier_id'   => auth()->id(),
        ]);

        $dispute->user?->notify(new DisputeStatusChangedNotification($dispute, $dispute->status, $dispute->revision_note));

        if (! $needsRevision) {
            $admins = User::whereHas('role', fn ($q) => $q->where('name', 'Admin'))->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new DisputeStatusChangedNotification($dispute, 'pending_admin_review', null, 'admin.disputes.show'));
            }
        }

        return redirect(route('verifier.index') . '#sanggahan-antrean-pane')->with('success', 'Status sanggahan diperbarui.');
    }

    public function confirmOwnership(string $id)
    {
        $dispute = NumberDispute::where('status', 'waiting_ownership')->findOrFail($id);

        $dispute->update([
            'status'                => 'pending',
            'ownership_verified_at' => now(),
            'verifier_id'           => auth()->id(),
        ]);

        $dispute->user?->notify(new DisputeStatusChangedNotification($dispute, 'pending'));

        return back()->with('success', 'Kepemilikan nomor terverifikasi. Silakan lanjutkan pemeriksaan bukti.');
    }

    private function ensureAccessible(NumberDispute $dispute): void
    {
        abort_unless(
            in_array($dispute->status, self::QUEUE_STATUSES, true)
                || (int) $dispute->verifier_id === (int) auth()->id(),
            403,
            'Anda tidak memiliki akses ke sanggahan ini.'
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
