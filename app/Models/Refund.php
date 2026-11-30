<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * PRD-05 FIN — Catatan refund manual (FIN-FR-019). Hanya Owner yang mencatat.
 * Hanya status Selesai yang mengurangi Pembayaran Bersih.
 * Tidak boleh dihapus (FIN-BR-009).
 */
class Refund extends Model
{
    protected $fillable = [
        'order_id', 'payment_id', 'refunded_at', 'amount', 'method_code', 'reference', 'reason', 'status', 'recorded_by_user_id',
    ];

    protected function casts(): array
    {
        return ['refunded_at' => 'datetime', 'amount' => 'integer'];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Catatan refund tidak boleh dihapus.'));
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
    public function recordedBy(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by_user_id'); }
}
