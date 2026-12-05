<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Role, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:190'],
            'role' => ['nullable', 'integer', 'exists:roles,id'],
            'type' => ['nullable', Rule::in(['admin', 'staff', 'unassigned'])],
        ]);

        $query = User::with('roles')
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($sub) => $sub
                ->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")))
            ->when($filters['role'] ?? null, fn ($query, $role) => $query->whereHas('roles', fn ($roles) => $roles->whereKey($role)))
            ->when(($filters['type'] ?? null) === 'admin', fn ($query) => $query->where('is_admin', true))
            ->when(($filters['type'] ?? null) === 'staff', fn ($query) => $query->where('is_admin', false)->whereHas('roles'))
            ->when(($filters['type'] ?? null) === 'unassigned', fn ($query) => $query->where('is_admin', false)->doesntHave('roles'));

        return view('admin.users.index', [
            'users' => $query->orderBy('name')->paginate(15)->withQueryString(),
            'roles' => Role::withCount('users')->orderBy('name')->get(),
            'stats' => [
                'total' => User::count(),
                'admins' => User::where('is_admin', true)->count(),
                'staff' => User::where('is_admin', false)->whereHas('roles')->count(),
                'unassigned' => User::where('is_admin', false)->doesntHave('roles')->count(),
            ],
        ]);
    }

    public function create()
    {
        return $this->form(new User);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $roles = $data['roles'] ?? [];
        unset($data['roles']);
        $data['password'] = Hash::make($data['password']);
        $data['is_admin'] = false;
        $data['is_judge'] = (bool) ($data['is_judge'] ?? false);
        $user = User::create($data);
        $user->roles()->sync($roles);
        return redirect()->route('admin.users.index')->with('success', 'Đã tạo tài khoản.');
    }

    public function edit(User $user)
    {
        return $this->form($user->load('roles'));
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->is_admin && !$request->user()->is($user), 403, 'Không thể sửa quản trị viên toàn quyền.');
        $data = $this->validated($request, $user);
        $roles = $data['roles'] ?? [];
        unset($data['roles']);
        if (empty($data['password'])) unset($data['password']);
        else $data['password'] = Hash::make($data['password']);
        $data['is_judge'] = (bool) ($data['is_judge'] ?? false);
        $user->update($data);
        if (!$user->is_admin) $user->roles()->sync($roles);
        return redirect()->route('admin.users.index')->with('success', 'Đã cập nhật tài khoản.');
    }

    public function destroy(Request $request, User $user)
    {
        abort_if($request->user()->is($user) || $user->is_admin, 403, 'Không thể xóa tài khoản này.');
        $user->delete();
        return back()->with('success', 'Đã xóa tài khoản.');
    }

    private function form(User $user)
    {
        return view('admin.users.form', ['user' => $user, 'roles' => Role::orderBy('name')->get()]);
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($user?->id)],
            'password' => [$user?->exists ? 'nullable' : 'required', 'confirmed', ...\App\Support\StaffPassword::rules()],
            'is_judge' => ['nullable', 'boolean'],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['integer', 'exists:roles,id'],
        ]);
    }
}
