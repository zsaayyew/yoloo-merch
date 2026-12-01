<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * PRD-05 FIN — Catatan pembayaran QRIS (FIN-FR-008, FIN-FR-009).
 * Tidak boleh dihapus (FIN-BR-009): salah catat diselesaikan dengan Void oleh Owner.
 * Ubah hanya lewat service Finance, bukan langsung dari controller.
 */
class Payment extends Model
{
    protected $fillable = [
        'order_id', 'paid_at', 'amount', 'method_code', 'reference', 'notes', 'status',
        'void_reason', 'voided_by_user_id', 'voided_at', 'recorded_by_user_id',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'voided_at' => 'datetime', 'amount' => 'integer'];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Catatan pembayaran tidak boleh dihapus. Gunakan Void oleh Owner.'));
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function refunds(): HasMany { return $this->hasMany(Refund::class); }
    public function recordedBy(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by_user_id'); }
    public function voidedBy(): BelongsTo { return $this->belongsTo(User::class, 'voided_by_user_id'); }
}
