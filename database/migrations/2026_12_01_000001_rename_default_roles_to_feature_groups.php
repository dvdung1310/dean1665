<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const NAMES = [
        'quan-tri-ky-thuat' => ['Quản trị kỹ thuật', 'Quản lý tài khoản & cấu hình website'],
        'ban-to-chuc-vu-hssv' => ['Ban Tổ chức/Vụ HSSV', 'Quản lý cuộc thi & hồ sơ dự thi'],
        'don-vi-cu-du-thi' => ['Đơn vị cử dự thi', 'Tra cứu dự án dự thi'],
        'giam-khao-to-cham' => ['Giám khảo/Tổ chấm', 'Xem hồ sơ dự án'],
        'to-truong-to-cham' => ['Tổ trưởng Tổ chấm', 'Quản lý dự án & tổng hợp điểm'],
        'hoi-dong-xet-chon-xet-giai' => ['Hội đồng xét chọn/xét giải', 'Tổng hợp điểm & đề xuất xét giải'],
    ];

    public function up(): void
    {
        $this->renameDefaults(0, 1);
    }

    public function down(): void
    {
        $this->renameDefaults(1, 0);
    }

    private function renameDefaults(int $from, int $to): void
    {
        foreach (self::NAMES as $slug => $names) {
            DB::table('roles')->where('slug', $slug)->where('name', $names[$from])
                ->update(['name' => $names[$to]]);
        }
    }
};
