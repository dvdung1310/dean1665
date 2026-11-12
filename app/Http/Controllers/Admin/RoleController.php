<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'module' => ['nullable', Rule::in(['dashboard', 'submissions', 'news', 'honors', 'videos', 'accounts', 'contacts'])],
            'usage' => ['nullable', Rule::in(['assigned', 'unused'])],
        ]);

        $query = Role::withCount('users')
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%")))
            ->when($filters['module'] ?? null, function ($query, $module) {
                $permissions = collect(config('permissions.groups'))
                    ->flatMap(fn ($items) => array_keys($items))
                    ->filter(fn ($permission) => str_starts_with($permission, $module.'.'));
                $query->where(function ($sub) use ($permissions) {
                    foreach ($permissions as $permission) $sub->orWhereJsonContains('permissions', $permission);
                });
            })
            ->when(($filters['usage'] ?? null) === 'assigned', fn ($query) => $query->has('users'))
            ->when(($filters['usage'] ?? null) === 'unused', fn ($query) => $query->doesntHave('users'));

        $allPermissions = collect(config('permissions.groups'))->flatMap(fn ($items) => $items);

        return view('admin.roles.index', [
            'roles' => $query->orderBy('name')->paginate(15)->withQueryString(),
            'permissionLabels' => $allPermissions,
            'stats' => [
                'total' => Role::count(),
                'assigned' => Role::has('users')->count(),
                'unused' => Role::doesntHave('users')->count(),
                'permissions' => $allPermissions->count(),
            ],
        ]);
    }

    public function create()
    {
        return $this->form(new Role);
    }

    public function store(Request $request)
    {
        Role::create($this->validated($request));
        return redirect()->route('admin.roles.index')->with('success', 'Đã tạo vai trò.');
    }

    public function edit(Role $role)
    {
        return $this->form($role);
    }

    public function update(Request $request, Role $role)
    {
        $role->update($this->validated($request, $role));
        return redirect()->route('admin.roles.index')->with('success', 'Đã cập nhật quyền của vai trò.');
    }

    public function destroy(Role $role)
    {
        abort_if($role->users()->exists(), 422, 'Không thể xóa vai trò đang được gán cho tài khoản.');
        $role->delete();
        return back()->with('success', 'Đã xóa vai trò.');
    }

    private function form(Role $role)
    {
        $groups = config('permissions.groups');
        if (!request()->user()->hasPermission('accounts.manage')) {
            $groups = ['Tin tức' => $groups['Tin tức']];
        }
        return view('admin.roles.form', ['role' => $role, 'groups' => $groups]);
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        $allPermissions = collect(config('permissions.groups'))->flatMap(fn ($items) => array_keys($items))->all();
        $allowedPermissions = $request->user()->hasPermission('accounts.manage')
            ? $allPermissions
            : array_keys(config('permissions.groups.Tin tức'));
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', Rule::unique('roles')->ignore($role?->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($allowedPermissions)],
        ]);
        $data['slug'] = Str::slug($data['slug'] ?: $data['name']);
        validator(['slug' => $data['slug']], ['slug' => Rule::unique('roles')->ignore($role?->id)])->validate();
        $selected = array_values(array_unique($data['permissions'] ?? []));
        if ($role && !$request->user()->hasPermission('accounts.manage')) {
            $preserved = array_diff($role->permissions ?? [], $allowedPermissions);
            $selected = array_values(array_unique([...$preserved, ...$selected]));
        }
        $data['permissions'] = $selected;
        return $data;
    }
}
