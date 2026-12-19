<?php

namespace App\Support;

use App\Models\Competition;
use App\Models\CompetitionInstitution;

class CompetitionProvinces
{
    public const NAMES = [
        'Thành phố Hà Nội', 'Thành phố Hồ Chí Minh', 'Thành phố Hải Phòng',
        'Thành phố Đà Nẵng', 'Thành phố Cần Thơ', 'Thành phố Huế',
        'Tỉnh Đồng Nai', 'Tỉnh An Giang', 'Tỉnh Bắc Ninh', 'Tỉnh Cà Mau',
        'Tỉnh Cao Bằng', 'Tỉnh Đắk Lắk', 'Tỉnh Điện Biên', 'Tỉnh Đồng Tháp',
        'Tỉnh Gia Lai', 'Tỉnh Hà Tĩnh', 'Tỉnh Hưng Yên', 'Tỉnh Khánh Hòa',
        'Tỉnh Lai Châu', 'Tỉnh Lạng Sơn', 'Tỉnh Lào Cai', 'Tỉnh Lâm Đồng',
        'Tỉnh Ninh Bình', 'Tỉnh Nghệ An', 'Tỉnh Phú Thọ', 'Tỉnh Quảng Ninh',
        'Tỉnh Quảng Ngãi', 'Tỉnh Quảng Trị', 'Tỉnh Sơn La', 'Tỉnh Tây Ninh',
        'Tỉnh Tuyên Quang', 'Tỉnh Thái Nguyên', 'Tỉnh Thanh Hóa', 'Tỉnh Vĩnh Long',
    ];

    /** Thêm đủ tỉnh/thành phố cho cuộc thi; bản ghi còn tên "Sở Giáo dục và Đào tạo …" được đổi tên, giữ nguyên id. Trả về số bản ghi thêm mới. */
    public static function seed(Competition $competition): int
    {
        $added = 0;
        foreach (self::NAMES as $province) {
            if (!$competition->institutions()->where('name', $province)->exists()) {
                $competition->institutions()->where('name', CompetitionInstitution::LEGACY_PROVINCE_PREFIX.$province)->update(['name' => $province]);
            }
            // Đủ số tỉnh thành thì tên chưa có là do quản trị viên đã đổi, không thêm lại tên gốc.
            if ($competition->provinces()->count() >= count(self::NAMES)) continue;
            $institution = $competition->institutions()->firstOrCreate(
                ['name' => $province],
                ['quota_group' => in_array($province, ['Thành phố Hà Nội', 'Thành phố Hồ Chí Minh'], true)
                    ? 'school_extended' : 'school'],
            );
            $added += (int) $institution->wasRecentlyCreated;
        }

        return $added;
    }
}
