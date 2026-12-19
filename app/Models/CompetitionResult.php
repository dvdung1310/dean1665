<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Kết quả xét chọn Chung kết và xét giải của một dự án. */
class CompetitionResult extends Model
{
    public const FINAL_STATUSES = ['proposed' => 'Đề xuất vào Chung kết', 'approved' => 'Đã duyệt vào Chung kết', 'rejected' => 'Không chọn'];
    public const AWARD_STATUSES = ['proposed' => 'Đề xuất', 'approved' => 'Đã phê duyệt'];
    public const AWARDS = ['first' => 'Giải Nhất', 'second' => 'Giải Nhì', 'third' => 'Giải Ba', 'encouragement' => 'Giải Khuyến khích'];
    public const SOURCES = ['state' => 'NSNN', 'sponsor' => 'Tài trợ'];

    protected $fillable = [
        'competition_id', 'project_id', 'final_status', 'final_note', 'final_approved_by', 'final_approved_at',
        'award_level', 'award_form', 'award_amount', 'award_source', 'award_status', 'award_approved_by', 'award_approved_at',
    ];

    protected $casts = ['final_approved_at' => 'datetime', 'award_approved_at' => 'datetime', 'award_amount' => 'integer'];

    public function awardLabel(): string { return self::AWARDS[$this->award_level] ?? ''; }

    /** Mức thưởng: mức riêng của dự án nếu có, không thì theo cấu hình cuộc thi. */
    public function amount(Competition $competition): int
    {
        return $this->award_level ? (int) ($this->award_amount ?? $competition->awardAmounts()[$this->award_level]) : 0;
    }
}
