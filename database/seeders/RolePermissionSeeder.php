<?php

namespace Database\Seeders;

use App\Models\{Competition, Role};
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['Quản lý tài khoản & cấu hình website', 'quan-tri-ky-thuat', ['dashboard.view', 'accounts.manage', 'system.settings.manage', 'system.audit.view', 'system.backups.manage']],
            ['Quản lý cuộc thi & hồ sơ dự thi', 'ban-to-chuc-vu-hssv', ['dashboard.view', 'submissions.projects.view', 'submissions.projects.review', 'submissions.projects.edit', 'submissions.projects.export', 'submissions.subjects.manage', 'submissions.categories.manage', 'submissions.rounds.manage', 'submissions.judges.assign', 'submissions.scores.view', 'submissions.results.approve']],
            ['Tra cứu dự án dự thi', 'don-vi-cu-du-thi', ['dashboard.view', 'submissions.projects.view']],
            ['Xem hồ sơ dự án', 'giam-khao-to-cham', ['dashboard.view', 'submissions.projects.view']],
            ['Quản lý dự án & tổng hợp điểm', 'to-truong-to-cham', ['dashboard.view', 'submissions.projects.view', 'submissions.scores.view']],
            ['Tổng hợp điểm & đề xuất xét giải', 'hoi-dong-xet-chon-xet-giai', ['dashboard.view', 'submissions.projects.view', 'submissions.scores.view', 'submissions.results.propose']],
        ];

        $competitionIds = Competition::pluck('id');
        foreach ($roles as [$name, $slug, $permissions]) {
            $permissions = collect($permissions)->flatMap(function (string $permission) use ($competitionIds) {
                if (!str_starts_with($permission, 'submissions.')) {
                    return [$permission];
                }

                $scoped = $competitionIds->map(fn ($id) => 'competition.'.$id.'.'.$permission);
                if ($permission === 'submissions.rounds.manage') {
                    $scoped->push('competitions.create');
                }

                return $scoped;
            })->all();
            Role::firstOrCreate(['slug' => $slug], compact('name', 'permissions'));
        }
    }
}
