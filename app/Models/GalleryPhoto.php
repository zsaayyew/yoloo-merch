<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class GalleryPhoto extends Model
{
    protected $fillable = ['gallery_item_id', 'path', 'alt_text', 'sort_order'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(GalleryItem::class, 'gallery_item_id');
    }

    public function publicUrl(): string
    {
        return preg_match('~^https?://~i', $this->path) === 1
            ? $this->path
            : Storage::disk('public')->url($this->path);
    }
}
