<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JudgePanelMember extends Model
{
    public const ROLES = ['leader' => 'Tổ trưởng', 'deputy' => 'Tổ phó', 'member' => 'Thành viên'];
    /** Vai trò được xem điểm của tổ. */
    public const MANAGERS = ['leader', 'deputy'];

    protected $fillable = ['judge_panel_id', 'judge_id', 'role'];

    public function panel(): BelongsTo { return $this->belongsTo(JudgePanel::class, 'judge_panel_id'); }

    public function roleLabel(): string { return self::ROLES[$this->role] ?? $this->role; }
}
