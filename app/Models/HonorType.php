<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class HonorType extends Model
{
    protected $fillable = ['name', 'slug', 'color', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function (HonorType $type) {
            if (blank($type->slug)) {
                $type->slug = Str::slug($type->name);
            }
        });
    }

    public function honors(): HasMany
    {
        return $this->hasMany(Honor::class, 'honor_type_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
