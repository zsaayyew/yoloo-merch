<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'category_id',
    'name',
    'slug',
    'description',
    'specifications',
    'price_model',
    'allows_direct_purchase',
    'status',
])]
class Product extends Model
{
    protected $fillable = ['category_id', 'name', 'slug', 'description', 'specifications', 'price_model', 'allows_direct_purchase', 'status'];

    protected function casts(): array { return ['specifications' => 'array', 'allows_direct_purchase' => 'boolean']; }

    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function images(): HasMany { return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id'); }
    public function optionGroups(): HasMany { return $this->hasMany(OptionGroup::class)->orderBy('sort_order')->orderBy('id'); }
    public function pricingConfigurations(): HasMany { return $this->hasMany(PricingConfiguration::class)->orderByDesc('effective_date')->orderByDesc('version'); }

    public function scopeActive($query) { return $query->where('status', 'active'); }
}
