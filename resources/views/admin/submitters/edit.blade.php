@extends('layouts.admin')
@section('title','Sửa tài khoản người đại diện')
@section('content')
<div class="submitter-edit-head"><div><h1>{{ $submitter->name }}</h1><p>Cập nhật thông tin đăng nhập và hồ sơ người đại diện.</p></div><a href="{{ route('admin.submitters.index') }}"><i class="fa-solid fa-arrow-left"></i> Danh sách tài khoản</a></div>
<form class="submitter-edit-layout" method="post" action="{{ route('admin.submitters.update',$submitter) }}">@csrf @method('put')
<section class="submitter-edit-main"><header><h2>Thông tin người đại diện</h2><p>Thông tin hồ sơ và liên hệ của tài khoản.</p></header><div class="submitter-edit-grid"><label>Họ và tên<input name="name" value="{{ old('name',$submitter->name) }}" required></label><label>Chức vụ<input name="position" value="{{ old('position',$submitter->position) }}"></label><label class="full">Đơn vị<input name="unit" value="{{ old('unit',$submitter->unit) }}"></label><label>Email<input type="email" name="email" value="{{ old('email',$submitter->email) }}" required></label><label>Số điện thoại<input name="phone" value="{{ old('phone',$submitter->phone) }}" required></label></div></section>
<aside class="submitter-edit-password"><div class="submitter-password-icon"><i class="fa-solid fa-key"></i></div><h2>Đặt lại mật khẩu</h2><p>Để trống nếu không muốn thay đổi mật khẩu hiện tại.</p><label>Mật khẩu mới<input type="password" name="password" autocomplete="new-password"></label><label>Nhập lại mật khẩu<input type="password" name="password_confirmation" autocomplete="new-password"></label></aside>
<div class="submitter-edit-actions"><a href="{{ route('admin.submitters.index') }}">Hủy</a><button><i class="fa-regular fa-floppy-disk"></i> Lưu thay đổi</button></div>
</form>
@endsection
