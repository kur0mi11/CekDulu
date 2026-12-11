<?php

namespace App\Http\Controllers;

use App\Models\NumberDispute;
use App\Models\User;
use App\Notifications\DisputeSubmittedNotification;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;

class WhatsAppWebhookController extends Controller
{
    public function handle(Request $request)
    {
        abort_unless(
            hash_equals((string) config('services.whatsapp.webhook_secret'), (string) $request->header('X-Webhook-Secret')),
            403
        );

        $sender  = Phone::normalize($request->input('sender'));
        $message = (string) $request->input('message', '');

        if (! $sender || ! preg_match('/CEK-\d{4}/i', $message, $matches)) {
            return response()->json(['status' => 'ignored']);
        }

        $code = strtoupper($matches[0]);

        $dispute = NumberDispute::where('reported_value', $sender)
            ->where('verification_code', $code)
            ->where('status', 'waiting_ownership')
            ->where('code_expires_at', '>=', now())
            ->first();

        if (! $dispute) {
            return response()->json(['status' => 'not_found_or_expired']);
        }

        $dispute->update([
            'status'                => 'pending',
            'ownership_verified_at' => now(),
        ]);

        $verifiers = User::whereHas('role', fn ($q) => $q->where('name', 'Verifier'))->get();
        if ($verifiers->isNotEmpty()) {
            Notification::send($verifiers, new DisputeSubmittedNotification($dispute));
        }

        return response()->json(['status' => 'verified']);
    }
}