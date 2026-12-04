<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Post extends Model
{
    protected $fillable = [
        'user_id',
        'featured_image_id',
        'news_category_id',
        'title',
        'slug',
        'excerpt',
        'introduction',
        'content',
        'status',
        'published_at',
        'views',
        'comments_count',
        'video_url',
        'post_group',
        'keywords',
        'featured_on_homepage',
        'allow_comments',
        'allow_print',
        'allow_send',
        'keep_copyright',
        'layout_id',
        'expires_at',
        'author_name',
        'source_name',
        'source_link_new_tab',
        'seo_title',
        'seo_description',
        'archive_after_expire',
        'contact_fanpage',
        'contact_email',
    ];
    protected function casts(): array { 
        return [
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'featured_on_homepage' => 'boolean',
            'allow_comments' => 'boolean',
            'allow_print' => 'boolean',
            'allow_send' => 'boolean',
            'keep_copyright' => 'boolean',
            'source_link_new_tab' => 'boolean',
            'archive_after_expire' => 'boolean',
        ]; 
    }

    public function author(): BelongsTo { return $this->belongsTo(User::class, 'user_id'); }
    public function featuredImage(): BelongsTo { return $this->belongsTo(Media::class, 'featured_image_id'); }
    public function newsCategory(): BelongsTo { return $this->belongsTo(NewsCategory::class); }

    /** Many-to-many relationship với tags */
    public function tags()
    {
        return $this->belongsToMany(Tag::class, 'post_tag');
    }

    /** Tất cả media đính kèm (ảnh thêm, video, PDF) qua bảng mediables */
    public function attachments(): MorphToMany
    {
        return $this->morphToMany(Media::class, 'mediable', 'mediables')
                    ->withPivot('sort_order', 'is_primary')
                    ->orderByPivot('sort_order');
    }

    /** Chỉ ảnh đính kèm */
    public function attachedImages(): MorphToMany
    {
        return $this->attachments()->wherePivot('is_primary', false)
                    ->where('mime_type', 'like', 'image/%');
    }

    /** Convert video URL (YouTube/Vimeo) sang embed URL */
    public function getVideoEmbedUrlAttribute(): ?string
    {
        if (empty($this->video_url)) return null;
        
        $url = $this->video_url;
        
        // YouTube patterns
        if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/ ]{11})/i', $url, $match)) {
            return 'https://www.youtube.com/embed/' . $match[1];
        }
        
        // Vimeo patterns
        if (preg_match('/vimeo\.com\/(?:video\/)?(\d+)/i', $url, $match)) {
            return 'https://player.vimeo.com/video/' . $match[1];
        }
        
        return null;
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status','published')->whereNotNull('published_at')->where('published_at','<=',now());
    }
}
