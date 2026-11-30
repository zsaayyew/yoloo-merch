<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Collaboration extends Model
{
    protected $fillable = ['organization_name', 'merchandise_type', 'short_description', 'logo_path', 'result_images', 'permission_reference', 'permission_date', 'status', 'sort_order'];
    protected function casts(): array { return ['result_images' => 'array', 'permission_date' => 'date']; }
    public function scopePublished($query) { return $query->where('status', 'published'); }
}
