@extends('layouts.admin')
@section('title','Tài khoản')
@section('content')
@php($canManageAccounts = auth()->user()->hasPermission('accounts.manage'))
<div class="user-stats">
    <article><span class="user-stat-icon blue"><i class="fa-solid fa-users"></i></span><div><strong>{{ $stats['total'] }}</strong><b>Tổng tài khoản</b><small>Toàn bộ người dùng quản trị</small></div></article>
    <article><span class="user-stat-icon navy"><i class="fa-solid fa-user-shield"></i></span><div><strong>{{ $stats['admins'] }}</strong><b>Quản trị viên</b><small>Tài khoản có toàn quyền</small></div></article>
    <article><span class="user-stat-icon amber"><i class="fa-solid fa-user-gear"></i></span><div><strong>{{ $stats['staff'] }}</strong><b>Đã phân quyền</b><small>Đang thuộc ít nhất một nhóm tính năng</small></div></article>
    <article><span class="user-stat-icon green"><i class="fa-solid fa-user-clock"></i></span><div><strong>{{ $stats['unassigned'] }}</strong><b>Chưa phân quyền</b><small>Cần gán nhóm tính năng để truy cập</small></div></article>
</div>

<section class="user-filter-card">
    <div class="user-filter-head"><div><h1>Danh sách tài khoản</h1><p>Quản lý tài khoản và phạm vi chức năng được phép sử dụng.</p></div>@if($canManageAccounts)<a class="user-add-btn" href="{{ route('admin.users.create') }}"><i class="fa-solid fa-plus"></i> Thêm tài khoản</a>@endif</div>
    <form class="user-filters" method="get" action="{{ route('admin.users.index') }}">
        <label class="user-search"><i class="fa-solid fa-magnifying-glass"></i><input name="q" value="{{ request('q') }}" placeholder="Tìm theo tên hoặc email..."></label>
        <label class="user-select"><i class="fa-solid fa-user-tag"></i><select name="role"><option value="">Tất cả nhóm tính năng</option>@foreach($roles as $role)<option value="{{ $role->id }}" @selected((string)request('role') === (string)$role->id)>{{ $role->name }} ({{ $role->users_count }})</option>@endforeach</select><i class="fa-solid fa-chevron-down"></i></label>
        <label class="user-select"><i class="fa-solid fa-filter"></i><select name="type"><option value="">Tất cả loại tài khoản</option><option value="admin" @selected(request('type')==='admin')>Quản trị viên</option><option value="staff" @selected(request('type')==='staff')>Đã phân quyền</option><option value="unassigned" @selected(request('type')==='unassigned')>Chưa phân quyền</option></select><i class="fa-solid fa-chevron-down"></i></label>
        <button class="user-filter-submit" type="submit"><i class="fa-solid fa-sliders"></i> Lọc</button>
        @if(request()->hasAny(['q','role','type']))<a class="user-filter-reset" href="{{ route('admin.users.index') }}"><i class="fa-solid fa-rotate-left"></i> Đặt lại</a>@endif
    </form>
</section>

<section class="user-table-card">
    <div class="user-result-bar"><span>Hiển thị <b>{{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }}</b> trong <b>{{ $users->total() }}</b> tài khoản</span>@if(request()->hasAny(['q','role','type']))<small>Kết quả đã được lọc</small>@endif</div>
    <div class="table-wrap"><table class="user-table"><thead><tr><th class="user-index">STT</th><th>Tài khoản</th><th>Liên hệ</th><th>Nhóm tính năng</th><th>Loại tài khoản</th><th>Cập nhật</th>@if($canManageAccounts)<th class="user-actions-head">Thao tác</th>@endif</tr></thead><tbody>
    @forelse($users as $user)
        @php($initial = mb_strtoupper(mb_substr(trim($user->name), 0, 1)))
        <tr>
            <td class="user-index">{{ ($users->firstItem() ?? 1) + $loop->index }}</td>
            <td><div class="user-identity"><div><b>{{ $user->name }}</b><small>ID #{{ str_pad($user->id,4,'0',STR_PAD_LEFT) }}</small></div></div></td>
            <td><span class="user-email"><i class="fa-regular fa-envelope"></i>{{ $user->email }}</span></td>
            <td><div class="user-role-list">@if($user->is_admin)<span class="user-role primary">Toàn quyền</span>@endif @foreach($user->roles as $role)<span class="user-role">{{ $role->name }}</span>@endforeach @if($user->is_judge)<span class="user-role">Cán bộ chấm thi</span>@endif @if(!$user->is_admin && !$user->is_judge && $user->roles->isEmpty())<span class="user-role empty">Chưa có nhóm tính năng</span>@endif</div></td>
            <td><div class="user-role-list">@if($user->is_admin)<span class="user-status admin"><i></i> Quản trị viên</span>@endif @if($user->is_judge)<span class="user-status active"><i></i> Giám khảo</span>@endif @if(!$user->is_admin && $user->roles->isNotEmpty())<span class="user-status active"><i></i> Đã phân quyền</span>@endif @if(!$user->is_admin && !$user->is_judge && $user->roles->isEmpty())<span class="user-status pending"><i></i> Chưa phân quyền</span>@endif</div></td>
            <td><span class="user-date">{{ $user->updated_at->format('d/m/Y') }}<small>{{ $user->updated_at->format('H:i') }}</small></span></td>
            @if($canManageAccounts)
            <td><div class="user-actions"><a href="{{ route('admin.users.edit',$user) }}" title="Chỉnh sửa"><i class="fa-regular fa-pen-to-square"></i></a>@if(!$user->is_admin && !auth()->user()->is($user))<form method="post" action="{{ route('admin.users.destroy',$user) }}" onsubmit="return confirm('Xóa tài khoản {{ addslashes($user->name) }}?')">@csrf @method('delete')<button title="Xóa"><i class="fa-regular fa-trash-can"></i></button></form>@endif</div></td>
            @endif
        </tr>
    @empty<tr><td colspan="{{ $canManageAccounts ? 7 : 6 }}"><div class="user-empty"><i class="fa-solid fa-user-slash"></i><b>Không tìm thấy tài khoản</b><span>Hãy thay đổi điều kiện lọc và thử lại.</span></div></td></tr>@endforelse
    </tbody></table></div>
    @if($users->hasPages())<div class="user-pagination">{{ $users->links() }}</div>@endif
</section>
@endsection
