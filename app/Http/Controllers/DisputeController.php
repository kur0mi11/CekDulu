<?php

namespace App\Http\Controllers;

use App\Models\NumberDispute;
use App\Models\Report;
use App\Models\User;
use App\Notifications\DisputeSubmittedNotification;
use App\Rules\PhoneNumber;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

class DisputeController extends Controller
{
    public function create(Request $request)
    {
        return view('disputes.create', ['nomor' => $request->query('nomor', '')]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'reported_value'      => ['required', 'string', 'max:30', new PhoneNumber],
            'incident_start_date' => ['required', 'date', 'before_or_equal:today'],
            'incident_end_date'   => ['required', 'date', 'after_or_equal:incident_start_date', 'before_or_equal:today'],
            'chronology'          => ['required', 'string', 'min:30', 'max:5000'],
            'evidence_file'       => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $normalized = Phone::normalize($validated['reported_value']);

        $hasVerifiedReport = Report::where('reported_type', 'phone')
            ->where('reported_value', $normalized)
            ->where('status', 'verified')
            ->exists();

        if (! $hasVerifiedReport) {
            return back()->withErrors(['reported_value' => 'Nomor ini tidak memiliki laporan terverifikasi.'])->withInput();
        }

        $hasActiveDispute = NumberDispute::where('reported_value', $normalized)
            ->whereIn('status', ['waiting_ownership', 'pending', 'need_revision', 'pending_admin_review'])
            ->exists();

        if ($hasActiveDispute) {
            return back()->withErrors(['reported_value' => 'Nomor ini sedang dalam proses sanggahan aktif.'])->withInput();
        }

        $path = $request->file('evidence_file')->store('disputes', 'local');
        $code = 'CEK-' . random_int(1000, 9999);

        $dispute = NumberDispute::create([
            'user_id'             => auth()->id(),
            'reported_value'      => $normalized,
            'incident_start_date' => $validated['incident_start_date'],
            'incident_end_date'   => $validated['incident_end_date'],
            'chronology'          => $validated['chronology'],
            'evidence_file'       => $path,
            'verification_code'   => $code,
            'code_expires_at'     => now()->addMinutes(30),
            'status'              => 'waiting_ownership',
        ]);

        $verifiers = User::whereHas('role', fn ($q) => $q->where('name', 'Verifier'))->get();
        if ($verifiers->isNotEmpty()) {
            Notification::send($verifiers, new DisputeSubmittedNotification($dispute));
        }

        return redirect()->route('disputes.show', $dispute)
            ->with('success', "Kirim kode {$code} dari nomor {$normalized} ke HP operasional CekDulu dalam 30 menit.");
    }

    public function show(NumberDispute $dispute)
    {
        abort_if($dispute->user_id !== auth()->id(), 403, 'Akses ditolak.');
        return view('disputes.show', compact('dispute'));
    }

    public function evidence(NumberDispute $dispute)
    {
        abort_if($dispute->user_id !== auth()->id(), 403, 'Akses ditolak.');
        abort_unless(Storage::disk('local')->exists($dispute->evidence_file), 404);
        return Storage::disk('local')->response($dispute->evidence_file);
    }
}