@extends('layouts.judge')
@section('title', 'Tài khoản của tôi')
@section('content')
<a class="judge-back" href="{{ route('judge.projects') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Dự án được phân công</a>
<section class="judge-profile">
    <h1>Tài khoản của tôi</h1>
    <form method="post" action="{{ route('judge.profile.update') }}">
        @csrf
        @method('put')
        <fieldset>
            <legend>Thông tin cá nhân</legend>
            <div class="judge-profile__fields">
                <label>Họ và tên
                    <input name="name" value="{{ old('name', $judge->name) }}" maxlength="150" autocomplete="name" required>
                </label>
                <label>Email đăng nhập
                    <input type="email" name="email" value="{{ old('email', $judge->email) }}" maxlength="190" autocomplete="username" required>
                </label>
            </div>
        </fieldset>
        <fieldset>
            <legend>Email và mật khẩu</legend>
            <p>Nhập mật khẩu hiện tại nếu đổi email hoặc mật khẩu. Để trống hai ô mật khẩu mới nếu muốn giữ mật khẩu đang dùng.</p>
            <label>Mật khẩu hiện tại
                <input type="password" name="current_password" autocomplete="current-password">
            </label>
            <div class="judge-profile__fields">
                <label>Mật khẩu mới
                    <input type="password" name="password" minlength="12" autocomplete="new-password">
                    <small>Tối thiểu 12 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</small>
                </label>
                <label>Xác nhận mật khẩu mới
                    <input type="password" name="password_confirmation" minlength="12" autocomplete="new-password">
                </label>
            </div>
        </fieldset>
        <button class="judge-profile__save" type="submit">Lưu thay đổi</button>
    </form>
</section>
@endsection
