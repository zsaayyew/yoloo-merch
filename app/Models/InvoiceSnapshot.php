<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use LogicException;

class InvoiceSnapshot extends Model
{
    protected $fillable = ['invoice_id', 'snapshot'];

    protected function casts(): array { return ['snapshot' => 'array']; }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Snapshot invoice bersifat immutable.'));
        static::deleting(fn () => throw new LogicException('Snapshot invoice tidak boleh dihapus.'));
    }

    public function invoice(): BelongsTo { return $this->belongsTo(Invoice::class); }
}
