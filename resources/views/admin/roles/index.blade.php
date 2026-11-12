@extends('layouts.admin')
@section('title','Vai trò & phân quyền')
@section('content')
<div class="role-stats">
    <article><span class="role-stat-icon blue"><i class="fa-solid fa-shield-halved"></i></span><div><strong>{{ $stats['total'] }}</strong><b>Tổng vai trò</b><small>Các nhóm quyền trong hệ thống</small></div></article>
    <article><span class="role-stat-icon green"><i class="fa-solid fa-user-check"></i></span><div><strong>{{ $stats['assigned'] }}</strong><b>Đang sử dụng</b><small>Đã được gán cho tài khoản</small></div></article>
    <article><span class="role-stat-icon amber"><i class="fa-solid fa-user-clock"></i></span><div><strong>{{ $stats['unused'] }}</strong><b>Chưa sử dụng</b><small>Chưa gán cho tài khoản nào</small></div></article>
    <article><span class="role-stat-icon navy"><i class="fa-solid fa-key"></i></span><div><strong>{{ $stats['permissions'] }}</strong><b>Quyền chức năng</b><small>Đang được cấu hình</small></div></article>
</div>

<section class="role-filter-card">
    <div class="role-filter-head"><div><h1>Danh sách vai trò</h1><p>Thiết lập nhóm quyền và phạm vi chức năng cho tài khoản quản trị.</p></div><a class="role-add-btn" href="{{ route('admin.roles.create') }}"><i class="fa-solid fa-plus"></i> Thêm vai trò</a></div>
    <form class="role-filters" method="get" action="{{ route('admin.roles.index') }}">
        <label class="role-search"><i class="fa-solid fa-magnifying-glass"></i><input name="q" value="{{ request('q') }}" placeholder="Tìm theo tên hoặc mã vai trò..."></label>
        <label class="role-select"><i class="fa-solid fa-layer-group"></i><select name="module"><option value="">Tất cả phân hệ</option><option value="dashboard" @selected(request('module')==='dashboard')>Tổng quan</option><option value="submissions" @selected(request('module')==='submissions')>Nộp bài</option><option value="news" @selected(request('module')==='news')>Tin tức</option><option value="honors" @selected(request('module')==='honors')>Vinh danh</option><option value="videos" @selected(request('module')==='videos')>Video khởi nghiệp</option><option value="accounts" @selected(request('module')==='accounts')>Tài khoản</option><option value="contacts" @selected(request('module')==='contacts')>Liên hệ</option></select><i class="fa-solid fa-chevron-down"></i></label>
        <label class="role-select"><i class="fa-solid fa-users"></i><select name="usage"><option value="">Tất cả trạng thái</option><option value="assigned" @selected(request('usage')==='assigned')>Đang sử dụng</option><option value="unused" @selected(request('usage')==='unused')>Chưa sử dụng</option></select><i class="fa-solid fa-chevron-down"></i></label>
        <button class="role-filter-submit" type="submit"><i class="fa-solid fa-sliders"></i> Lọc</button>
        @if(request()->hasAny(['q','module','usage']))<a class="role-filter-reset" href="{{ route('admin.roles.index') }}"><i class="fa-solid fa-rotate-left"></i> Đặt lại</a>@endif
    </form>
</section>

<section class="role-table-card">
    <div class="role-result-bar"><span>Hiển thị <b>{{ $roles->firstItem() ?? 0 }}–{{ $roles->lastItem() ?? 0 }}</b> trong <b>{{ $roles->total() }}</b> vai trò</span>@if(request()->hasAny(['q','module','usage']))<small>Kết quả đã được lọc</small>@endif</div>
    <div class="table-wrap"><table class="role-table"><thead><tr><th class="role-index">STT</th><th>Vai trò</th><th>Quyền được cấp</th><th>Số quyền</th><th>Tài khoản</th><th>Trạng thái</th><th class="role-actions-head">Thao tác</th></tr></thead><tbody>
    @forelse($roles as $role)<tr>
        <td class="role-index">{{ ($roles->firstItem() ?? 1) + $loop->index }}</td>
        <td><div class="role-identity"><div><b>{{ $role->name }}</b><small>{{ $role->slug }}</small></div></div></td>
        <td><div class="role-permission-list">@foreach(array_slice($role->permissions ?? [],0,3) as $permission)<span title="{{ $permission }}">{{ $permissionLabels[$permission] ?? $permission }}</span>@endforeach @if(count($role->permissions ?? []) > 3)<em>+{{ count($role->permissions)-3 }} quyền</em>@endif</div></td>
        <td><span class="role-count">{{ count($role->permissions ?? []) }}</span></td>
        <td><span class="role-users"><i class="fa-regular fa-user"></i><b>{{ $role->users_count }}</b> tài khoản</span></td>
        <td>@if($role->users_count)<span class="role-status active"><i></i> Đang sử dụng</span>@else<span class="role-status unused"><i></i> Chưa sử dụng</span>@endif</td>
        <td><div class="role-actions"><a href="{{ route('admin.roles.edit',$role) }}" title="Sửa quyền"><i class="fa-regular fa-pen-to-square"></i></a><form method="post" action="{{ route('admin.roles.destroy',$role) }}" onsubmit="return confirm('Xóa vai trò {{ addslashes($role->name) }}?')">@csrf @method('delete')<button title="Xóa" @disabled($role->users_count)><i class="fa-regular fa-trash-can"></i></button></form></div></td>
    </tr>@empty<tr><td colspan="7"><div class="role-empty"><i class="fa-solid fa-shield-halved"></i><b>Không tìm thấy vai trò</b><span>Hãy thay đổi điều kiện lọc và thử lại.</span></div></td></tr>@endforelse
    </tbody></table></div>
    @if($roles->hasPages())<div class="role-pagination">{{ $roles->links() }}</div>@endif
</section>
@endsection
