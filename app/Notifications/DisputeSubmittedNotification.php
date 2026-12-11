<?php

namespace App\Notifications;

use App\Models\NumberDispute;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DisputeSubmittedNotification extends Notification
{
    use Queueable;

    public function __construct(public NumberDispute $dispute) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'dispute_id'     => $this->dispute->id,
            'reported_value' => $this->dispute->reported_value,
            'title'          => 'Sanggahan Nomor Masuk',
            'message'        => "Sanggahan nomor {$this->dispute->reported_value} dengan kode verifikasi {$this->dispute->verification_code}. Cek pesan masuk di HP operasional.",
            'url'            => route('verifier.disputes.show', $this->dispute->id),
            'icon'           => 'shield-exclamation',
            'badge_class'    => 'info',
        ];
    }
}