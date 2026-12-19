<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectReviewEvent extends Model
{
    public const UPDATED_AT = null;

    public const ACTIONS = [
        'decision' => 'Kết quả thẩm định',
        'category' => 'Chuyển lĩnh vực',
        'supplemented' => 'Đơn vị bổ sung hồ sơ',
    ];

    protected $fillable = [
        'project_review_id', 'action', 'decision', 'reason', 'supplement_deadline', 'from_category_id', 'from_category_name',
        'to_category_id', 'to_category_name', 'user_id', 'notified_to', 'notified_at', 'notify_error',
    ];

    protected $casts = ['supplement_deadline' => 'datetime', 'notified_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
