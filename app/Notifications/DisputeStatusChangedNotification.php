<?php

namespace App\Notifications;

use App\Models\NumberDispute;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class DisputeStatusChangedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public NumberDispute $dispute,
        public string $status,
        public ?string $note = null,
        public string $targetRoute = 'disputes.show'
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $label = NumberDispute::STATUS_LABELS[$this->status] ?? $this->status;

        return [
            'dispute_id'     => $this->dispute->id,
            'reported_value' => $this->dispute->reported_value,
            'title'          => "Status Sanggahan: {$label}",
            'message'        => $this->note
                ? "Sanggahan nomor {$this->dispute->reported_value} berstatus {$label}. Catatan: {$this->note}"
                : "Sanggahan nomor {$this->dispute->reported_value} kini berstatus {$label}.",
            'url'            => route($this->targetRoute, $this->dispute->id),
            'icon'           => 'bell-fill',
            'badge_class'    => $this->status === 'approved' ? 'success' : 'warning',
        ];
    }
}