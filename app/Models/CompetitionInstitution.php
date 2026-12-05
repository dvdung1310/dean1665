<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompetitionInstitution extends Model
{
    public const QUOTA_GROUPS = [
        'school' => 'Sở GDĐT',
        'school_extended' => 'Sở GDĐT hưởng hạn mức mở rộng (Hà Nội, TP. Hồ Chí Minh)',
        'university' => 'Trường GDĐH',
        'vocational' => 'Trường GDNN',
    ];

    protected $fillable = ['name', 'description', 'quota_group', 'parent_id'];

    public function parent(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function schools(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function institutionGroup(): string
    {
        return match ($this->quota_group) {
            'university', 'vocational' => $this->quota_group,
            default => 'school',
        };
    }

    public function isProvince(): bool
    {
        return in_array($this->quota_group, ['school', 'school_extended'], true) && $this->parent_id === null;
    }
}
