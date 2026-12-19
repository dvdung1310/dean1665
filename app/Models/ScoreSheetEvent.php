<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScoreSheetEvent extends Model
{
    public const UPDATED_AT = null;
    public const ACTIONS = ['draft_saved' => 'Lưu nháp', 'submitted' => 'Nộp phiếu', 'reopened' => 'Mở lại phiếu', 'admin_updated' => 'Ban Tổ chức sửa điểm'];

    protected $fillable = ['score_sheet_id', 'action', 'reason', 'total_score', 'user_id'];

    public function user(): BelongsTo { return $this->belongsTo(User::class); }

    public function actionLabel(): string { return self::ACTIONS[$this->action] ?? $this->action; }
}
