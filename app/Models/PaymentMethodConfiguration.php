<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Model;

class PaymentMethodConfiguration extends Model
{
    protected $fillable = ['method_code', 'qris_identifier', 'media_path', 'instruction_text', 'is_active', 'updated_by_user_id'];

    protected function casts(): array { return ['is_active' => 'boolean']; }

    public function updatedBy(): BelongsTo { return $this->belongsTo(User::class, 'updated_by_user_id'); }
}
