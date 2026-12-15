<?php

namespace App\Http\Controllers;

use App\Models\NumberDispute;
use App\Notifications\DisputeStatusChangedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminDisputeController extends Controller
{
    private const VISIBLE_STATUSES = ['pending_admin_review', 'approved', 'rejected'];

    public function index(Request $request)
    {
        $queue = NumberDispute::with(['user', 'verifier'])
            ->where('status', 'pending_admin_review')
            ->oldest()
            ->orderBy('id')
            ->paginate(10, ['*'], 'queue_page')
            ->withQueryString()
            ->fragment('antrean-pane');

        $history = NumberDispute::with(['user', 'verifier', 'admin'])
            ->whereIn('status', ['approved', 'rejected'])
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'history_page')
            ->withQueryString()
            ->fragment('riwayat-pane');

        $activeTab = $request->has('history_page') && ! $request->has('queue_page')
            ? 'riwayat'
            : 'antrean';

        return view('admin.disputes.index', compact('queue', 'history', 'activeTab'));
    }

    public function show(NumberDispute $dispute)
    {
        abort_unless(in_array($dispute->status, self::VISIBLE_STATUSES, true), 404);

        $dispute->load(['user', 'verifier', 'admin']);

        return view('admin.disputes.show', compact('dispute'));
    }

    public function evidence(NumberDispute $dispute)
    {
        abort_unless(in_array($dispute->status, self::VISIBLE_STATUSES, true), 404);

        abort_unless(
            $dispute->evidence_file && Storage::disk('local')->exists($dispute->evidence_file),
            404,
            'File bukti tidak ditemukan di server.'
        );

        return Storage::disk('local')->response($dispute->evidence_file);
    }

    public function approve(Request $request, string $id)
    {
        $dispute = NumberDispute::where('status', 'pending_admin_review')->findOrFail($id);

        $validated = $request->validate([
            'public_clarification' => 'required|string|min:20|max:500',
        ]);

        $dispute->update([
            'status'               => 'approved',
            'admin_id'             => auth()->id(),
            'public_clarification' => $validated['public_clarification'],
            'revision_note'        => null,
            'approved_at'          => now(),
        ]);

        $dispute->user?->notify(new DisputeStatusChangedNotification($dispute, 'approved'));

        return redirect(route('admin.index') . '#sanggahan-antrean-pane')->with('success', 'Klarifikasi publik disetujui dan tayang.');
    }

    public function reject(Request $request, string $id)
    {
        $dispute = NumberDispute::where('status', 'pending_admin_review')->findOrFail($id);

        $validated = $request->validate([
            'rejection_reason' => 'required|string|min:10|max:1000',
        ]);

        $dispute->update([
            'status'               => 'rejected',
            'admin_id'             => auth()->id(),
            'revision_note'        => $validated['rejection_reason'],
            'public_clarification' => null,
        ]);

        $dispute->user?->notify(new DisputeStatusChangedNotification($dispute, 'rejected', $validated['rejection_reason']));

        return redirect(route('admin.index') . '#sanggahan-antrean-pane')->with('success', 'Sanggahan ditolak.');
    }
}
