@extends('layouts.admin')
@section('title', 'Thông tin cá nhân')
@section('content')
<div class="admin-title"><div><h1>Thông tin cá nhân</h1><p>Cập nhật tên, email đăng nhập và mật khẩu của tài khoản.</p></div></div>

<form class="profile-form" method="post" action="{{ route('admin.profile.update') }}">
    @csrf @method('put')
    <section class="panel profile-card">
        <div class="profile-card-heading"><span><i class="fa-regular fa-user"></i></span><div><h2>Thông tin tài khoản</h2><p>Thông tin dùng để hiển thị và đăng nhập quản trị.</p></div></div>
        <div class="profile-grid">
            <label>Họ và tên<input name="name" value="{{ old('name', $user->name) }}" maxlength="120" required></label>
            <label>Email đăng nhập<input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="180" required></label>
        </div>
    </section>

    <section class="panel profile-card">
        <div class="profile-card-heading"><span><i class="fa-solid fa-lock"></i></span><div><h2>Đổi mật khẩu</h2><p>Để trống cả ba ô nếu không muốn thay đổi mật khẩu.</p></div></div>
        <div class="profile-grid">
            <label class="span-2">Mật khẩu hiện tại<input type="password" name="current_password" autocomplete="current-password"></label>
            <label>Mật khẩu mới<input type="password" name="password" autocomplete="new-password" minlength="12"><small>Tối thiểu 12 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</small></label>
            <label>Xác nhận mật khẩu mới<input type="password" name="password_confirmation" autocomplete="new-password" minlength="12"></label>
        </div>
    </section>

    <div class="profile-actions"><button class="btn" type="submit"><i class="fa-regular fa-floppy-disk"></i> Lưu thay đổi</button></div>
</form>
@endsection
