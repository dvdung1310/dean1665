<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class NewsCategory extends Model
{
    protected $fillable = ['name', 'slug', 'parent_id', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function parent()
    {
        return $this->belongsTo(NewsCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(NewsCategory::class, 'parent_id')->orderBy('sort_order');
    }

    public function posts()
    {
        return $this->hasMany(Post::class, 'news_category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRoots($query)
    {
        return $query->whereNull('parent_id');
    }

    /** id của danh mục này và mọi danh mục con cháu. */
    public function descendantIdsWithSelf(): array
    {
        $ids = [$this->id];
        $level = [$this->id];
        while ($level) {
            $level = static::whereIn('parent_id', $level)->whereNotIn('id', $ids)->pluck('id')->all();
            $ids = array_merge($ids, $level);
        }
        return array_map('intval', $ids);
    }

    /**
     * Lấy toàn bộ cây danh mục dạng flat với indent prefix
     * Dùng để render <select> đa cấp
     */
    public static function flatTree(?int $excludeId = null): array
    {
        $roots = static::with('children.children.children')
            ->whereNull('parent_id')
            ->orderBy('sort_order')
            ->get();

        $result = [];
        static::buildTree($roots, $result, 0, $excludeId);
        return $result;
    }

    private static function buildTree($items, array &$result, int $depth, ?int $excludeId): void
    {
        foreach ($items as $item) {
            if ($excludeId && $item->id === $excludeId) continue;
            $item->depth_prefix = str_repeat('— ', $depth);
            $result[] = $item;
            if ($item->children->isNotEmpty()) {
                static::buildTree($item->children, $result, $depth + 1, $excludeId);
            }
        }
    }

    protected static function booted(): void
    {
        static::saving(function ($cat) {
            if (empty($cat->slug)) {
                $cat->slug = Str::slug($cat->name);
            }
        });
    }
}
