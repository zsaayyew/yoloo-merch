<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['customer_name', 'customer_role', 'rating', 'quote', 'photo_path', 'is_published', 'sort_order'])]
class Testimonial extends Model
{
    protected $fillable = ['display_name', 'ordered_product', 'review_text', 'rating', 'photo_path', 'photo_alt', 'consent_reference', 'consent_date', 'status', 'sort_order'];
    protected function casts(): array { return ['rating' => 'integer', 'consent_date' => 'date']; }
    public function scopePublished($query) { return $query->where('status', 'published'); }
}
