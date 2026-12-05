<?php

namespace Tests\Feature;

use App\Models\{Competition, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Database\Seeders\RolePermissionSeeder;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_keeps_full_access(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/roles')->assertOk();
    }

    public function test_staff_can_only_access_routes_granted_by_role(): void
    {
        $role = Role::create(['name' => 'Biên tập viên', 'slug' => 'bien-tap-vien', 'permissions' => ['news.view']]);
        $user = User::factory()->create(['is_admin' => false]);
        $user->roles()->attach($role);

        $this->actingAs($user)->get('/admin/posts')->assertOk();
        $this->actingAs($user)->get('/admin/posts/create')->assertForbidden();
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/admin/contact-messages')->assertForbidden();
    }

    public function test_feature_groups_display_menu_names_for_granted_permissions(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $role = Role::create([
            'name' => 'Nhóm nội dung website',
            'slug' => 'nhom-noi-dung-website',
            'permissions' => ['news.view', 'news.create', 'honors.manage'],
        ]);

        $this->actingAs($admin)->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Tính năng menu')
            ->assertSee('Tin tức & Sự kiện')
            ->assertSee('Danh mục hình ảnh')
            ->assertSee('Thư viện ảnh');

        $this->get(route('admin.roles.edit', $role))
            ->assertOk()
            ->assertSee('name="permissions[]" value="news.view" checked', false);
    }

    public function test_news_permission_manager_cannot_assign_account_permissions(): void
    {
        $role = Role::create(['name' => 'Quản lý quyền tin', 'slug' => 'quan-ly-quyen-tin', 'permissions' => ['news.permissions.manage']]);
        $user = User::factory()->create(['is_admin' => false]);
        $user->roles()->attach($role);

        $this->actingAs($user)->post('/admin/roles', [
            'name' => 'Leo thang quyền',
            'permissions' => ['accounts.manage'],
        ])->assertSessionHasErrors('permissions.0');
    }

    public function test_official_roles_follow_the_responsibility_matrix(): void
    {
        $competition = Competition::create([
            'name' => 'Cuộc thi mẫu',
            'slug' => 'cuoc-thi-mau',
            'submission_starts_at' => now()->subDay(),
            'submission_ends_at' => now()->addDay(),
        ]);
        $this->seed(RolePermissionSeeder::class);
        $scope = 'competition.'.$competition->id.'.';

        $technical = Role::where('slug', 'quan-tri-ky-thuat')->firstOrFail();
        $organizer = Role::where('slug', 'ban-to-chuc-vu-hssv')->firstOrFail();
        $leader = Role::where('slug', 'to-truong-to-cham')->firstOrFail();
        $council = Role::where('slug', 'hoi-dong-xet-chon-xet-giai')->firstOrFail();

        $this->assertTrue($technical->hasPermission('system.settings.manage'));
        $this->assertFalse($technical->hasPermission('submissions.projects.edit'));
        $this->assertFalse($technical->hasPermission('submissions.scores.edit'));
        $this->assertTrue($organizer->hasPermission($scope.'submissions.judges.assign'));
        $this->assertFalse($organizer->hasPermission($scope.'submissions.scores.edit'));
        $this->assertTrue($leader->hasPermission($scope.'submissions.scores.view'));
        $this->assertFalse($leader->hasPermission($scope.'submissions.scores.edit'));
        $this->assertTrue($council->hasPermission($scope.'submissions.results.propose'));
        $this->assertFalse($council->hasPermission($scope.'submissions.scores.edit'));
        $this->assertFalse($organizer->hasPermission('submissions.projects.view'));
    }
}
