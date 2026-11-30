<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OptionValue extends Model
{
    protected $fillable = ['option_group_id', 'label', 'is_active', 'sort_order', 'forbidden_combinations'];
    protected function casts(): array { return ['is_active' => 'boolean', 'forbidden_combinations' => 'array']; }
    public function group(): BelongsTo { return $this->belongsTo(OptionGroup::class, 'option_group_id'); }
}
