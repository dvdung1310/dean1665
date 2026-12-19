<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

/** Tổ chấm thi: phụ trách một số đối tượng dự thi và lĩnh vực, gồm tổ trưởng, tổ phó và các thành viên. */
class JudgePanel extends Model
{
    protected $fillable = ['competition_id', 'name', 'audience_ids', 'category_ids', 'note', 'sort_order'];

    protected function casts(): array
    {
        return ['audience_ids' => 'array', 'category_ids' => 'array'];
    }

    public function competition(): BelongsTo { return $this->belongsTo(Competition::class); }

    public function members(): HasMany
    {
        return $this->hasMany(JudgePanelMember::class)
            ->orderByRaw("CASE role WHEN 'leader' THEN 0 WHEN 'deputy' THEN 1 ELSE 2 END")->orderBy('id');
    }

    public function audienceIds(): array
    {
        return array_values(array_unique(array_map('intval', $this->audience_ids ?? [])));
    }

    public function categoryIds(): array
    {
        return array_values(array_unique(array_map('intval', $this->category_ids ?? [])));
    }
}
