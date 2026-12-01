<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PRD-05 FIN - Pengaturan metode pembayaran (FIN-FR-020).
 * Saat ini hanya QRIS. Baris dibuat otomatis saat pertama dibuka (nonaktif sampai Owner mengisinya).
 */
class PaymentMethodConfiguration extends Model
{
    protected $fillable = ['method_code', 'qris_identifier', 'media_path', 'instruction_text', 'is_active', 'updated_by_user_id'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function updatedBy(): BelongsTo { return $this->belongsTo(User::class, 'updated_by_user_id'); }
}
