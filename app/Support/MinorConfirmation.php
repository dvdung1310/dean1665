<?php

namespace App\Support;

use Carbon\Carbon;

/** Xác nhận điện tử của đơn vị khi đội thi có người chưa thành niên (dưới 18 tuổi); văn bản gốc lưu tại đơn vị. */
class MinorConfirmation
{
    public const FIELD = 'minor_confirmation';
    public const AGE = 18;
    public const LABEL = 'Đơn vị xác nhận đội thi có thành viên chưa thành niên đã được cha mẹ hoặc người giám hộ đồng ý cho tham gia; văn bản gốc được lưu tại đơn vị, không cần nộp văn bản đính kèm ở đây.';
    public const MESSAGE = 'Đội thi có thành viên chưa đủ 18 tuổi: đơn vị cần tích xác nhận về người chưa thành niên trước khi nộp chính thức.';

    /** @param iterable<string|null> $birthDates */
    public static function needed(iterable $birthDates): bool
    {
        foreach ($birthDates as $date) {
            if (self::isMinor($date)) return true;
        }

        return false;
    }

    public static function isMinor(?string $date): bool
    {
        if (blank($date)) return false;
        try {
            return Carbon::parse($date)->addYears(self::AGE)->isFuture();
        } catch (\Throwable) {
            return false;
        }
    }
}
