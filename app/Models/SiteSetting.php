<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['setting_key', 'setting_value', 'setting_group', 'setting_label', 'input_type'])]
class SiteSetting extends Model
{
    protected $fillable = ['key', 'value', 'label', 'group', 'value_type', 'is_public', 'updated_by_user_id'];

    protected function casts(): array { return ['is_public' => 'boolean']; }

    /** @return array<string, string> */
    public static function publicValues(): array
    {
        return static::query()->where('is_public', true)->pluck('value', 'key')->all();
    }
}
