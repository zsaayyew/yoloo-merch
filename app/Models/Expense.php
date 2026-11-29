<?php

namespace App\Models;

use App\Enums\ExpenseType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * PRD-05 FIN - Pengeluaran (FIN-FR-012).
 * Soft delete + alasan + pengguna penghapus (hanya Owner yang boleh menghapus).
 */
class Expense extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'expense_category_id',
        'type',
        'expense_date',
        'title',
        'supplier',
        'items',
        'total_amount',
        'notes',
        'created_by_user_id',
        'deletion_reason',
        'deleted_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'type' => ExpenseType::class,
            'expense_date' => 'date',
            'items' => 'array',
            'total_amount' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by_user_id');
    }
}
