<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Đề xuất chuyển suất Chung kết giữa hai lĩnh vực trong cùng một khối. Chỉ có hiệu lực khi Ban Tổ chức duyệt. */
class SlotTransfer extends Model
{
    public const STATUSES = ['pending' => 'Chờ duyệt', 'approved' => 'Đã duyệt', 'rejected' => 'Không duyệt', 'cancelled' => 'Đã rút'];

    protected $fillable = ['competition_id', 'audience_id', 'from_category_id', 'to_category_id', 'slots', 'reason', 'basis', 'judge_panel_id',
        'proposed_by', 'status', 'review_note', 'reviewed_by', 'reviewed_at', 'slots_before', 'slots_after'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime', 'slots_before' => 'array', 'slots_after' => 'array'];
    }

    public function competition(): BelongsTo { return $this->belongsTo(Competition::class); }
    public function panel(): BelongsTo { return $this->belongsTo(JudgePanel::class, 'judge_panel_id'); }
    public function proposer(): BelongsTo { return $this->belongsTo(User::class, 'proposed_by'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }

    public function isPending(): bool { return $this->status === 'pending'; }
    public function statusLabel(): string { return self::STATUSES[$this->status] ?? $this->status; }
}
