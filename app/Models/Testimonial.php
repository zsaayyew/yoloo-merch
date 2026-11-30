<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    protected $fillable = ['display_name', 'ordered_product', 'review_text', 'rating', 'photo_path', 'photo_alt', 'consent_reference', 'consent_date', 'status', 'sort_order'];
    protected function casts(): array { return ['rating' => 'integer', 'consent_date' => 'date']; }
    public function scopePublished($query) { return $query->where('status', 'published'); }
}
