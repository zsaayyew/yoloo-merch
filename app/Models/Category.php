<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'is_active', 'sort_order'])]
class Category extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'is_active', 'sort_order'];

    public function products(): HasMany { return $this->hasMany(Product::class); }

    public function scopeActive($query) { return $query->where('is_active', true); }
}
