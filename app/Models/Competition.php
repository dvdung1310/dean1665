<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Competition extends Model
{
    protected $fillable = ['name','slug','image_id','description','submission_starts_at','submission_ends_at','is_active','evidence_max_files','evidence_total_mb'];
    protected function casts(): array { return ['submission_starts_at'=>'datetime','submission_ends_at'=>'datetime','tables_provisioned_at'=>'datetime','is_active'=>'boolean']; }
    public function image(): BelongsTo { return $this->belongsTo(Media::class); }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $ids = $user->visibleCompetitionIds();

        return $ids === null ? $query : $query->whereKey($ids);
    }

    public function acceptsProjectEdits(): bool
    {
        return $this->is_active && $this->submission_ends_at && now()->lt($this->submission_ends_at);
    }
    public function categories(): HasMany { return $this->hasMany(CompetitionCategory::class)->orderBy('sort_order')->orderBy('name'); }
    public function audiences(): HasMany { return $this->hasMany(CompetitionAudience::class)->orderBy('sort_order')->orderBy('name'); }
    public function institutions(): HasMany { return $this->hasMany(CompetitionInstitution::class)->orderBy('name'); }

    public function provinces(): HasMany { return $this->hasMany(CompetitionInstitution::class)->whereNull('parent_id')->whereIn('quota_group',['school','school_extended'])->orderBy('name'); }

    public function institutionsByName(): Collection
    {
        return $this->institutions->sortBy(function (CompetitionInstitution $institution) {
            $name = preg_replace('/^Sở Giáo dục và Đào tạo (?:Thành phố|tỉnh)\s+/iu', '', $institution->name);

            return Str::lower(Str::ascii($name, 'vi'));
        }, SORT_NATURAL);
    }
}
