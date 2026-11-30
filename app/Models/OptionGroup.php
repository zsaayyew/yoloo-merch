<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_id', 'name', 'is_required', 'sort_order'])]
class OptionGroup extends Model
{
    protected $fillable = ['product_id', 'name', 'is_required', 'sort_order'];
    protected function casts(): array { return ['is_required' => 'boolean']; }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function values(): HasMany { return $this->hasMany(OptionValue::class)->orderBy('sort_order')->orderBy('id'); }
}
