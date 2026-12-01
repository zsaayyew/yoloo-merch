<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'price_model', 'status', 'effective_date', 'version', 'base_price', 'config'])]
class PricingConfiguration extends Model
{
    protected $fillable = ['product_id', 'price_model', 'status', 'effective_date', 'version', 'base_price', 'config'];
    protected function casts(): array { return ['effective_date' => 'date', 'config' => 'array']; }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
