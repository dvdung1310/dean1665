<?php

namespace App\Support;

use App\Models\Competition;

class CompetitionProvinces
{
    public const NAMES = [
        'Thành phố Hà Nội', 'Thành phố Hồ Chí Minh', 'Thành phố Hải Phòng',
        'Thành phố Đà Nẵng', 'Thành phố Cần Thơ', 'Thành phố Huế',
        'tỉnh Đồng Nai', 'tỉnh An Giang', 'tỉnh Bắc Ninh', 'tỉnh Cà Mau',
        'tỉnh Cao Bằng', 'tỉnh Đắk Lắk', 'tỉnh Điện Biên', 'tỉnh Đồng Tháp',
        'tỉnh Gia Lai', 'tỉnh Hà Tĩnh', 'tỉnh Hưng Yên', 'tỉnh Khánh Hòa',
        'tỉnh Lai Châu', 'tỉnh Lạng Sơn', 'tỉnh Lào Cai', 'tỉnh Lâm Đồng',
        'tỉnh Ninh Bình', 'tỉnh Nghệ An', 'tỉnh Phú Thọ', 'tỉnh Quảng Ninh',
        'tỉnh Quảng Ngãi', 'tỉnh Quảng Trị', 'tỉnh Sơn La', 'tỉnh Tây Ninh',
        'tỉnh Tuyên Quang', 'tỉnh Thái Nguyên', 'tỉnh Thanh Hóa', 'tỉnh Vĩnh Long',
    ];

    public static function seed(Competition $competition): void
    {
        foreach (self::NAMES as $province) {
            $competition->institutions()->firstOrCreate(
                ['name' => 'Sở Giáo dục và Đào tạo '.$province],
                ['quota_group' => in_array($province, ['Thành phố Hà Nội', 'Thành phố Hồ Chí Minh'], true)
                    ? 'school_extended' : 'school'],
            );
        }
    }
}
