<?php

namespace Tests\Feature;

use App\Models\{Post, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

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
}
