<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Ban tổ chức',
                'slug' => 'ban-to-chuc',
                'permissions' => [
                    'dashboard.view',
                    'submissions.projects.view',
                    'submissions.subjects.manage',
                    'submissions.categories.manage',
                    'submissions.judges.manage',
                    'submissions.rounds.manage',
                    'news.view',
                    'news.create',
                    'news.edit',
                    'news.categories.manage',
                    'honors.manage',
                    'videos.manage',
                    'contacts.manage',
                ],
            ],
            [
                'name' => 'Quản lý nộp bài',
                'slug' => 'quan-ly-nop-bai',
                'permissions' => [
                    'dashboard.view',
                    'submissions.projects.view',
                    'submissions.subjects.manage',
                    'submissions.categories.manage',
                    'submissions.judges.manage',
                    'submissions.rounds.manage',
                ],
            ],
            [
                'name' => 'Quản lý tin tức',
                'slug' => 'quan-ly-tin-tuc',
                'permissions' => [
                    'dashboard.view',
                    'news.view',
                    'news.create',
                    'news.edit',
                    'news.categories.manage',
                    'news.permissions.manage',
                ],
            ],
            [
                'name' => 'Biên tập viên',
                'slug' => 'bien-tap-vien',
                'permissions' => [
                    'dashboard.view',
                    'news.view',
                    'news.create',
                    'news.edit',
                ],
            ],
            [
                'name' => 'Quản lý truyền thông',
                'slug' => 'quan-ly-truyen-thong',
                'permissions' => [
                    'dashboard.view',
                    'news.view',
                    'news.create',
                    'news.edit',
                    'honors.manage',
                    'videos.manage',
                ],
            ],
            [
                'name' => 'Chăm sóc liên hệ',
                'slug' => 'cham-soc-lien-he',
                'permissions' => [
                    'dashboard.view',
                    'contacts.manage',
                ],
            ],
            [
                'name' => 'Quản lý tài khoản',
                'slug' => 'quan-ly-tai-khoan',
                'permissions' => [
                    'dashboard.view',
                    'accounts.manage',
                ],
            ],
            [
                'name' => 'Chỉ xem',
                'slug' => 'chi-xem',
                'permissions' => [
                    'dashboard.view',
                    'submissions.projects.view',
                    'news.view',
                ],
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['slug' => $role['slug']],
                ['name' => $role['name'], 'permissions' => $role['permissions']],
            );
        }
    }
}
