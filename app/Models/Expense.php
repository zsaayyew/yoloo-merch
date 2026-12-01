<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * PRD-05 FIN - Pengeluaran (FIN-FR-012).
 * Soft delete + alasan + pengguna penghapus (hanya Owner yang boleh menghapus).
 */
class Expense extends Model
{
    protected $fillable = [
        'expense_date', 'kind', 'expense_category_id', 'item_name', 'quantity', 'unit_price', 'total_amount',
        'supplier', 'notes', 'receipt_path', 'created_by_user_id', 'archived_at',
    ];

    protected function casts(): array
    {
        return ['expense_date' => 'date', 'quantity' => 'decimal:2', 'unit_price' => 'integer', 'total_amount' => 'integer', 'archived_at' => 'datetime'];
    }

    public function category(): BelongsTo { return $this->belongsTo(ExpenseCategory::class, 'expense_category_id'); }
    public function createdBy(): BelongsTo { return $this->belongsTo(User::class, 'created_by_user_id'); }
}
