<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Competition, Role, User};
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RoleController extends Controller
{
    public function index(Request $request)
    {
        $menuItems = config('permissions.menu_items');
        $legacyLabels = $this->legacyLabels();
        foreach ($this->competitions() as $competition) {
            $prefix = 'competition.'.$competition->id.'.';
            foreach (config('permissions.competition_menu') as $feature => [$label, , $legacy]) {
                $label = $competition->name.' · '.$label;
                $menuItems[$prefix.$feature] = [$label];
                foreach ($legacy as $permission) {
                    $menuItems[$prefix.$permission][] = $label;
                }
            }
            foreach (config('permissions.competition_extra') as $feature => $label) {
                $menuItems[$prefix.$feature] = [$competition->name.' · '.$label];
            }
            foreach (array_keys($legacyLabels) as $permission) {
                if (str_starts_with($permission, 'submissions.')) {
                    $menuItems[$prefix.$permission] ??= [];
                }
            }
        }
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'module' => ['nullable', Rule::in(['dashboard', 'submissions', 'news', 'honors', 'gallery', 'videos', 'accounts', 'system', 'contacts'])],
            'usage' => ['nullable', Rule::in(['assigned', 'unused'])],
        ]);

        $query = Role::withCount('users')
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$term}%")
                ->orWhere('slug', 'like', "%{$term}%")))
            ->when($filters['module'] ?? null, function ($query, $module) use ($menuItems, $legacyLabels) {
                $prefixes = match ($module) {
                    'submissions' => ['submissions.', 'competition.', 'competitions.'],
                    'system' => ['system.', 'banners.', 'media.'],
                    default => [$module.'.'],
                };
                $permissions = collect(array_keys($menuItems + $legacyLabels))
                    ->filter(fn ($permission) => Str::startsWith($permission, $prefixes));
                $query->where(function ($sub) use ($permissions) {
                    foreach ($permissions as $permission) $sub->orWhereJsonContains('permissions', $permission);
                });
            })
            ->when(($filters['usage'] ?? null) === 'assigned', fn ($query) => $query->has('users'))
            ->when(($filters['usage'] ?? null) === 'unused', fn ($query) => $query->doesntHave('users'));

        return view('admin.roles.index', [
            'roles' => $query->orderBy('name')->paginate(15)->withQueryString(),
            'menuItems' => $menuItems,
            'stats' => [
                'total' => Role::count(),
                'assigned' => Role::has('users')->count(),
                'unused' => Role::doesntHave('users')->count(),
                'permissions' => collect($menuItems)->flatten()->unique()->count(),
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
        return redirect()->route('admin.roles.index')->with('success', 'Đã tạo nhóm tính năng.');
    }

    public function edit(Role $role)
    {
        return $this->form($role);
    }

    public function update(Request $request, Role $role)
    {
        $role->update($this->validated($request, $role));
        return redirect()->route('admin.roles.index')->with('success', 'Đã cập nhật quyền của nhóm tính năng.');
    }

    public function destroy(Role $role)
    {
        abort_if($role->users()->exists(), 422, 'Không thể xóa nhóm tính năng đang được gán cho tài khoản.');
        $role->delete();
        return back()->with('success', 'Đã xóa nhóm tính năng.');
    }

    private function form(Role $role)
    {
        return view('admin.roles.form', ['role' => $role, 'groups' => $this->groups(request()->user(), $role)]);
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        $groups = $this->groups($request->user(), $role);
        $allowedPermissions = collect($groups)->flatMap(fn ($group) => array_keys($group['items']))->all();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100', Rule::unique('roles')->ignore($role?->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in($allowedPermissions)],
        ]);
        $data['slug'] = Str::slug(($data['slug'] ?? null) ?: $data['name']);
        validator(['slug' => $data['slug']], ['slug' => Rule::unique('roles')->ignore($role?->id)])->validate();
        $selected = array_values(array_unique($data['permissions'] ?? []));
        if ($role && !$this->canManageAllFeatures($request->user())) {
            $preserved = array_diff($role->permissions ?? [], $allowedPermissions);
            $selected = array_values(array_unique([...$preserved, ...$selected]));
        }
        $data['permissions'] = $selected;
        return $data;
    }

    private function canManageAllFeatures(User $user): bool
    {
        return $user->hasPermission('accounts.manage') || $user->hasPermission('accounts.permissions.manage');
    }

    private function competitions(): Collection
    {
        return Competition::orderByDesc('is_active')->latest()->get(['id', 'name']);
    }

    private function legacyLabels(): array
    {
        return collect(config('permissions.groups'))->flatMap(fn ($items) => $items)->all();
    }

    private function groups(User $user, ?Role $role): array
    {
        if (!$this->canManageAllFeatures($user)) {
            return [['label' => 'Tin tức & Sự kiện', 'items' => config('permissions.groups.Tin tức')]];
        }

        $groups = [];
        $existing = $role?->permissions ?? [];
        $legacyLabels = $this->legacyLabels();
        foreach (config('permissions.navigation') as $label => $permissions) {
            $groups[] = ['label' => $label, 'items' => $permissions];
            if ($label !== 'Cuộc thi') {
                continue;
            }
            foreach ($this->competitions() as $competition) {
                $prefix = 'competition.'.$competition->id.'.';
                $items = [];
                foreach (config('permissions.competition_menu') as $feature => [$featureLabel]) {
                    $items[$prefix.$feature] = $featureLabel;
                }
                foreach (config('permissions.competition_extra') as $feature => $featureLabel) {
                    $items[$prefix.$feature] = $featureLabel;
                }
                foreach ($existing as $permission) {
                    if (str_starts_with($permission, $prefix.'submissions.')) {
                        $legacy = substr($permission, strlen($prefix));
                        $items[$permission] = ($legacyLabels[$legacy] ?? $legacy).' (quyền cũ)';
                    }
                }
                $groups[] = ['label' => $competition->name, 'items' => $items, 'competition' => true];
            }
        }
        $legacy = array_intersect_key($legacyLabels, array_flip($existing));
        $standard = collect(config('permissions.navigation'))->flatMap(fn ($items) => array_keys($items))->all();
        $legacy = array_diff_key($legacy, array_flip($standard));
        if ($legacy) {
            $groups[] = ['label' => 'Quyền cũ', 'items' => $legacy];
        }

        return $groups;
    }
}
