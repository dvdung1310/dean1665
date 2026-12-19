<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Phiếu chấm của một giám khảo cho một dự án ở một vòng. */
class ScoreSheet extends Model
{
    public const STATUSES = ['draft' => 'Bản nháp', 'submitted' => 'Đã nộp · khóa'];

    protected $fillable = ['competition_id', 'project_id', 'round_id', 'judge_id', 'status', 'criteria_scores', 'comments', 'saved_at', 'submitted_at'];

    protected function casts(): array
    {
        return ['criteria_scores' => 'array', 'saved_at' => 'datetime', 'submitted_at' => 'datetime'];
    }

    public function events(): HasMany { return $this->hasMany(ScoreSheetEvent::class)->latest('id'); }

    public function isLocked(): bool { return $this->status === 'submitted'; }

    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
}
