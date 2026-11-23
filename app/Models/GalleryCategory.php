<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GalleryCategory extends Model
{
    protected $fillable = ['title', 'image_id', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function image()
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function items()
    {
        return $this->hasMany(GalleryItem::class, 'gallery_category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
