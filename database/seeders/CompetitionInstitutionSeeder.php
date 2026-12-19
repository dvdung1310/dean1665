<?php

namespace Database\Seeders;

use App\Models\Competition;
use App\Support\CompetitionProvinces;
use Illuminate\Database\Seeder;

/** Nạp 34 tỉnh/thành phố cho mọi cuộc thi; chạy lại không tạo trùng. Danh sách ở CompetitionProvinces::NAMES. */
class CompetitionInstitutionSeeder extends Seeder
{
    public function run(): void
    {
        $added = 0;
        $competitions = 0;

        foreach (Competition::query()->lazyById() as $competition) {
            $added += CompetitionProvinces::seed($competition);
            $competitions++;
        }

        $this->command?->info('Đã xử lý '.count(CompetitionProvinces::NAMES)." tỉnh/thành phố cho {$competitions} cuộc thi, thêm {$added} bản ghi.");
    }
}
