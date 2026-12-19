<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

/**
 * Cờ kiểm tra của một dự án. Cờ không bao giờ bị xóa: khi ban tổ chức xử lý xong, cờ chuyển sang trạng thái đã xác minh
 * và vẫn được giữ lại cùng lịch sử để biết dự án đã từng bị gắn cờ.
 */
class ProjectFlag extends Model
{
    public const TYPES = [
        'duplicate_member' => ['Trùng thành viên giữa các dự án', 'Gắn cờ để Ban Tổ chức xác minh; không tự kết luận danh tính trùng.'],
        'two_officers' => ['Dự án nộp qua hai đầu mối', 'Gắn cờ để Ban Tổ chức xác minh; không tự kết luận danh tính trùng.'],
        'competed_before' => ['Đã dự thi / đạt giải tại cuộc thi khác', 'Yêu cầu kê khai; gắn cờ dự án nghi trùng dựa trên dữ liệu có sẵn; Ban Tổ chức thẩm định phần phát triển mới.'],
        'page_limit' => ['Nội dung thuyết minh vượt 10 trang', 'Chỉ kiểm tra tổng trang nếu phù hợp; không tự loại khi không xác định được trang bìa/minh chứng.'],
        'minor_confirmation' => ['Thiếu xác nhận của đơn vị về người chưa thành niên', 'Chặn nộp khi không có xác nhận theo mẫu điện tử; văn bản gốc quản lý tại đơn vị.'],
        'judge_conflict' => ['Nghi xung đột lợi ích với giám khảo', 'Gắn cờ khi giám khảo cùng đơn vị hoặc trùng tên người liên quan đến dự án; Ban Tổ chức xác minh và đổi phân công nếu cần.'],
        'score_gap' => ['Điểm giám khảo chênh lệch lớn', 'Chênh lệch từ 20 điểm trở lên giữa các giám khảo; Ban Tổ chức đối soát và ghi kết quả xử lý.'],
        'content_review' => ['Nội dung vi phạm pháp luật, sở hữu trí tuệ, tính nguyên gốc', 'Ban Tổ chức xử lý theo hồ sơ, phản ánh và xác minh; phần mềm không tự quyết định.'],
    ];

    public const STATUSES = [
        'open' => 'Chờ xác minh',
        'checking' => 'Đang xác minh',
        'cleared' => 'Đã xác minh – hợp lệ',
        'violation' => 'Xác nhận vi phạm',
    ];

    public const RESOLVED = ['cleared', 'violation'];

    protected $fillable = [
        'competition_id', 'project_id', 'type', 'signature', 'reason', 'details', 'details_hash', 'status', 'auto',
        'still_detected', 'detected_at', 'last_detected_at', 'created_by', 'resolved_by', 'resolved_at', 'note',
    ];

    protected $casts = [
        'details' => 'array', 'auto' => 'boolean', 'still_detected' => 'boolean',
        'detected_at' => 'datetime', 'last_detected_at' => 'datetime', 'resolved_at' => 'datetime',
    ];

    public function events(): HasMany
    {
        return $this->hasMany(ProjectFlagEvent::class)->latest('id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isResolved(): bool
    {
        return in_array($this->status, self::RESOLVED, true);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type][0] ?? $this->type;
    }

    public function policy(): string
    {
        return self::TYPES[$this->type][1] ?? '';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
