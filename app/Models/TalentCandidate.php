<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cá nhân được đề xuất vào Talent Pool. */
class TalentCandidate extends Model
{
    public const STATUSES = ['proposed' => 'Đề xuất', 'approved' => 'Đã phê duyệt', 'rejected' => 'Không đề xuất'];

    protected $fillable = [
        'competition_id', 'project_id', 'member_id', 'name', 'school', 'role', 'evidence', 'highlights', 'scores', 'votes_for', 'votes_total',
        'comments', 'status', 'approved_by', 'approved_at',
    ];

    protected $casts = ['scores' => 'array', 'votes_for' => 'integer', 'votes_total' => 'integer', 'approved_at' => 'datetime'];

    /** Điểm cá nhân = tổng điểm các tiêu chí; null khi chưa chấm đủ. */
    public function total(int $criteria): ?float
    {
        $scores = collect($this->scores ?? [])->take($criteria)->filter(fn ($score) => filled($score));

        return $scores->count() === $criteria ? (float) $scores->sum() : null;
    }

    public function voteRate(): ?float
    {
        return $this->votes_total ? ($this->votes_for ?? 0) / $this->votes_total : null;
    }
}
