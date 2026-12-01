<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Bukti pembayaran yang pelanggan kirim untuk ditinjau Admin atau Owner. */
class PaymentProof extends Model
{
    protected $fillable = [
        'order_id',
        'original_name',
        'stored_path',
        'mime_type',
        'size_bytes',
        'submitted_at',
        'payment_id',
        'reviewed_by_user_id',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'size_bytes' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function isPending(): bool
    {
        return $this->reviewed_at === null;
    }

    public function statusLabel(): string
    {
        if ($this->isPending()) {
            return 'Menunggu verifikasi';
        }

        if ($this->rejection_reason !== null) {
            return 'Ditolak';
        }

        return $this->payment_id !== null ? 'Terverifikasi' : 'Ditinjau';
    }
}
