<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** PRD-05 FIN - Kategori pengeluaran (FIN-FR-012). Tidak dihapus, hanya dinonaktifkan. */
class ExpenseCategory extends Model
{
    protected $fillable = ['name', 'kind', 'is_active'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function expenses(): HasMany { return $this->hasMany(Expense::class, 'expense_category_id'); }
}
