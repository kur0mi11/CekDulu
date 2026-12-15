<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NumberDispute extends Model
{
    public const STATUS_LABELS = [
        'waiting_ownership'    => 'Menunggu Verifikasi Nomor',
        'pending'              => 'Menunggu Pemeriksaan',
        'need_revision'        => 'Perlu Revisi',
        'pending_admin_review' => 'Menunggu Peninjauan Admin',
        'approved'             => 'Klarifikasi Disetujui',
        'rejected'             => 'Ditolak',
        'expired'              => 'Kedaluwarsa',
    ];

    protected $fillable = [
        'user_id', 'reported_value', 'incident_start_date', 'incident_end_date',
        'chronology', 'evidence_file', 'verification_code', 'code_expires_at',
        'ownership_verified_at', 'status', 'verifier_id', 'admin_id',
        'revision_note', 'public_clarification', 'approved_at',
    ];

    protected $casts = [
        'incident_start_date'   => 'date',
        'incident_end_date'     => 'date',
        'code_expires_at'       => 'datetime',
        'ownership_verified_at' => 'datetime',
        'approved_at'           => 'datetime',
    ];

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? (string) $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return match ($this->status) {
            'waiting_ownership', 'pending' => 'bg-warning text-dark',
            'need_revision'                => 'bg-danger',
            'pending_admin_review'         => 'bg-info text-dark',
            'approved'                     => 'bg-success',
            default                        => 'bg-secondary',
        };
    }

    public function user()     { return $this->belongsTo(User::class); }
    public function verifier() { return $this->belongsTo(User::class, 'verifier_id'); }
    public function admin()    { return $this->belongsTo(User::class, 'admin_id'); }
}