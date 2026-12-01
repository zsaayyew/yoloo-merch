<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class Invoice extends Model
{
    protected $fillable = [
        'order_id', 'invoice_number', 'issued_at', 'due_at', 'status', 'revises_invoice_id',
        'cancelled_by_user_id', 'cancelled_at', 'cancellation_reason', 'pdf_file_path', 'terms', 'issued_by_user_id',
    ];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'due_at' => 'date', 'cancelled_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::deleting(fn () => throw new LogicException('Invoice terbit tidak boleh dihapus.'));
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function snapshot(): HasOne { return $this->hasOne(InvoiceSnapshot::class); }
    public function revises(): BelongsTo { return $this->belongsTo(self::class, 'revises_invoice_id'); }
    public function revisions(): \Illuminate\Database\Eloquent\Relations\HasMany { return $this->hasMany(self::class, 'revises_invoice_id'); }
    public function issuedBy(): BelongsTo { return $this->belongsTo(User::class, 'issued_by_user_id'); }
}
