<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

/** Kết quả thẩm định hiện tại của một dự án (Hợp lệ / Yêu cầu bổ sung / Không hợp lệ) và lĩnh vực ban đầu. */
class ProjectReview extends Model
{
    public const DECISIONS = [
        'valid' => 'Hợp lệ',
        'supplement' => 'Yêu cầu bổ sung',
        'invalid' => 'Không hợp lệ',
    ];

    protected $fillable = [
        'competition_id', 'project_id', 'decision', 'reason', 'supplement_deadline', 'supplemented_at',
        'reviewed_by', 'reviewed_at', 'original_category_id', 'original_category_name',
    ];

    protected $casts = ['supplement_deadline' => 'datetime', 'supplemented_at' => 'datetime', 'reviewed_at' => 'datetime'];

    public function events(): HasMany
    {
        return $this->hasMany(ProjectReviewEvent::class)->latest('id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function decisionLabel(): string
    {
        return self::DECISIONS[$this->decision] ?? 'Chưa thẩm định';
    }

    /** Đơn vị còn được bổ sung hồ sơ: đang yêu cầu bổ sung và chưa quá hạn. */
    public function supplementOpen(): bool
    {
        return $this->decision === 'supplement' && (!$this->supplement_deadline || $this->supplement_deadline->isFuture());
    }

    public function categoryChanged(): bool
    {
        return $this->original_category_id !== null;
    }
}
