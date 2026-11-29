<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * PRD-05 FIN - Pengaturan metode pembayaran (FIN-FR-020).
 * Saat ini hanya QRIS. Baris dibuat otomatis saat pertama dibuka (nonaktif sampai Owner mengisinya).
 */
class PaymentMethodConfiguration extends Model
{
    public const METHOD_QRIS = 'qris';

    protected $fillable = [
        'method',
        'label',
        'is_active',
        'account_name',
        'account_identifier',
        'qr_image_path',
        'instructions',
        'updated_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Pengaturan QRIS; dibuat (nonaktif) jika belum ada. */
    public static function qris(): self
    {
        return static::query()->firstOrCreate(
            ['method' => self::METHOD_QRIS],
            ['label' => 'QRIS', 'is_active' => false],
        );
    }

    /** URL relatif terhadap host yang sedang dibuka, supaya tidak bergantung APP_URL. */
    public function qrImageUrl(): ?string
    {
        return $this->qr_image_path ? asset('storage/'.$this->qr_image_path) : null;
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
