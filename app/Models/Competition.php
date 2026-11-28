<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class Competition extends Model
{
    protected $fillable = ['name','slug','image_id','description','submission_starts_at','submission_ends_at','is_active'];
    protected function casts(): array { return ['submission_starts_at'=>'datetime','submission_ends_at'=>'datetime','tables_provisioned_at'=>'datetime','is_active'=>'boolean']; }
    public function image(): BelongsTo { return $this->belongsTo(Media::class); }
    public function categories(): HasMany { return $this->hasMany(CompetitionCategory::class)->orderBy('sort_order')->orderBy('name'); }
    public function audiences(): HasMany { return $this->hasMany(CompetitionAudience::class)->orderBy('sort_order')->orderBy('name'); }
}
