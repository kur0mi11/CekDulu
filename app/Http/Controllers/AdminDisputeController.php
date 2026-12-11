<?php

namespace App\Http\Controllers;

use App\Models\NumberDispute;
use App\Notifications\DisputeStatusChangedNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminDisputeController extends Controller
{
    public function index()
    {
        $disputes = NumberDispute::where('status', 'pending_admin_review')->latest()->paginate(10);
        return view('admin.disputes.index', compact('disputes'));
    }

    public function show(NumberDispute $dispute)
    {
        return view('admin.disputes.show', compact('dispute'));
    }

    public function evidence(NumberDispute $dispute)
    {
        abort_unless(Storage::disk('local')->exists($dispute->evidence_file), 404);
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

        return redirect()->route('admin.disputes.index')->with('success', 'Klarifikasi publik disetujui dan tayang.');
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

        return redirect()->route('admin.disputes.index')->with('success', 'Sanggahan ditolak.');
    }
}