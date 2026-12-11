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
    public function index()
    {
        $disputes = NumberDispute::where('status', 'pending')
            ->latest()
            ->paginate(10);

        return view('verifier.disputes.index', compact('disputes'));
    }

    public function show(NumberDispute $dispute)
    {
        return view('verifier.disputes.show', compact('dispute'));
    }

    public function evidence(NumberDispute $dispute)
    {
        abort_unless(Storage::disk('local')->exists($dispute->evidence_file), 404);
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

        return redirect()->route('verifier.disputes.index')->with('success', 'Status sanggahan diperbarui.');
    }
}