<?php

namespace Database\Seeders;

use App\Models\Competition;
use Illuminate\Database\Seeder;

class CompetitionInstitutionSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Sở Giáo dục và Đào tạo Thành phố Hà Nội',
            'Sở Giáo dục và Đào tạo Thành phố Hồ Chí Minh',
            'Sở Giáo dục và Đào tạo Thành phố Hải Phòng',
            'Sở Giáo dục và Đào tạo Thành phố Đà Nẵng',
            'Sở Giáo dục và Đào tạo Thành phố Cần Thơ',
            'Sở Giáo dục và Đào tạo Thành phố Huế',
            'Sở Giáo dục và Đào tạo tỉnh Đồng Nai',
            'Sở Giáo dục và Đào tạo tỉnh An Giang',
            'Sở Giáo dục và Đào tạo tỉnh Bắc Ninh',
            'Sở Giáo dục và Đào tạo tỉnh Cà Mau',
            'Sở Giáo dục và Đào tạo tỉnh Cao Bằng',
            'Sở Giáo dục và Đào tạo tỉnh Đắk Lắk',
            'Sở Giáo dục và Đào tạo tỉnh Điện Biên',
            'Sở Giáo dục và Đào tạo tỉnh Đồng Tháp',
            'Sở Giáo dục và Đào tạo tỉnh Gia Lai',
            'Sở Giáo dục và Đào tạo tỉnh Hà Tĩnh',
            'Sở Giáo dục và Đào tạo tỉnh Hưng Yên',
            'Sở Giáo dục và Đào tạo tỉnh Khánh Hòa',
            'Sở Giáo dục và Đào tạo tỉnh Lai Châu',
            'Sở Giáo dục và Đào tạo tỉnh Lạng Sơn',
            'Sở Giáo dục và Đào tạo tỉnh Lào Cai',
            'Sở Giáo dục và Đào tạo tỉnh Lâm Đồng',
            'Sở Giáo dục và Đào tạo tỉnh Ninh Bình',
            'Sở Giáo dục và Đào tạo tỉnh Nghệ An',
            'Sở Giáo dục và Đào tạo tỉnh Phú Thọ',
            'Sở Giáo dục và Đào tạo tỉnh Quảng Ninh',
            'Sở Giáo dục và Đào tạo tỉnh Quảng Ngãi',
            'Sở Giáo dục và Đào tạo tỉnh Quảng Trị',
            'Sở Giáo dục và Đào tạo tỉnh Sơn La',
            'Sở Giáo dục và Đào tạo tỉnh Tây Ninh',
            'Sở Giáo dục và Đào tạo tỉnh Tuyên Quang',
            'Sở Giáo dục và Đào tạo tỉnh Thái Nguyên',
            'Sở Giáo dục và Đào tạo tỉnh Thanh Hóa',
            'Sở Giáo dục và Đào tạo tỉnh Vĩnh Long',
        ];

        $added = 0;
        $competitions = 0;

        foreach (Competition::query()->lazyById() as $competition) {
            foreach ($names as $name) {
                $institution = $competition->institutions()->firstOrCreate(
                    ['name' => $name],
                    ['quota_group' => in_array($name, array_slice($names, 0, 2), true) ? 'school_extended' : 'school'],
                );
                $added += (int) $institution->wasRecentlyCreated;
            }

            $competitions++;
        }

        $this->command?->info("Đã xử lý ".count($names)." cơ sở cho {$competitions} cuộc thi, thêm {$added} bản ghi.");
    }
}
