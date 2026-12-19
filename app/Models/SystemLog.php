<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Nhật ký hệ thống: các thao tác sửa, xóa, đổi trạng thái của dự án. Chỉ ghi thêm, không sửa. */
class SystemLog extends Model
{
    public const UPDATED_AT = null;

    /** Mã thao tác => [nhãn, màu]. */
    public const ACTIONS = [
        'updated' => ['Sửa dự án', '#0b3d91'],
        'deleted' => ['Xóa dự án', '#b42318'],
        'status' => ['Đổi trạng thái', '#b54708'],
        'round' => ['Đổi vòng thi', '#6941c6'],
        'review' => ['Thẩm định', '#027a48'],
        'result' => ['Xét chọn & giải thưởng', '#c11574'],
        'flag' => ['Gắn cờ kiểm tra', '#475467'],
    ];

    public const ACTORS = ['admin' => 'Quản trị', 'submitter' => 'Người nộp hồ sơ'];

    protected $fillable = [
        'user_id', 'submitter_id', 'actor_name', 'actor_type', 'competition_id', 'project_id', 'project_code', 'project_title',
        'action', 'summary', 'changes', 'note', 'ip',
    ];

    protected $casts = ['changes' => 'array', 'created_at' => 'datetime'];

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function actionLabel(): string
    {
        return self::ACTIONS[$this->action][0] ?? $this->action;
    }

    public function actionColor(): string
    {
        return self::ACTIONS[$this->action][1] ?? '#475467';
    }
}
