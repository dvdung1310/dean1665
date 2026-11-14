<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Honor extends Model
{
    protected $fillable = [
        'honor_type_id',
        'year',
        'title',
        'description',
        'image_id',
        'link',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'year' => 'integer',
        'sort_order' => 'integer',
    ];

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function honorType(): BelongsTo
    {
        return $this->belongsTo(HonorType::class, 'honor_type_id');
    }

    public function individuals(): HasMany
    {
        return $this->hasMany(HonorIndividual::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeByYear($query, $year)
    {
        return $query->where('year', $year);
    }

    public function scopeByType($query, $typeId)
    {
        return $query->where('honor_type_id', $typeId);
    }
}
