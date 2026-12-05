@extends('auth.admin-layout', ['title' => 'Xác thực đăng nhập'])

@section('content')
    <span class="auth-form-icon"><i class="fa-solid fa-shield-halved"></i></span>
    @if ($changePassword)
        <h2>Đặt mật khẩu mới</h2>
        <p>Mật khẩu cần ít nhất 12 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</p>
    @else
        <h2>Nhập mã OTP</h2>
        <p>Mã 6 chữ số đã được gửi đến email đăng nhập của bạn và có hiệu lực trong 5 phút.</p>
    @endif
    @if ($errors->any())
        <div class="auth-error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><span>{{ $errors->first() }}</span></div>
    @endif
    <form class="auth-form" method="post" action="{{ route('staff.otp') }}">
        @csrf
        @if ($changePassword)
            <label for="password">Mật khẩu mới</label>
            <div class="auth-input @error('password') has-error @enderror">
                <i class="fa-solid fa-lock"></i>
                <input id="password" type="password" name="password" minlength="12" autocomplete="new-password" required autofocus>
            </div>
            <label for="password_confirmation">Xác nhận mật khẩu mới</label>
            <div class="auth-input">
                <i class="fa-solid fa-lock"></i>
                <input id="password_confirmation" type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required>
            </div>
        @else
            <label for="code">Mã OTP</label>
            <div class="auth-input @error('code') has-error @enderror">
                <i class="fa-solid fa-key"></i>
                <input id="code" name="code" placeholder="Nhập mã 6 chữ số" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus>
            </div>
        @endif
        <button class="auth-submit" type="submit">
            <span>{{ $changePassword ? 'Lưu mật khẩu và đăng nhập' : 'Xác thực' }}</span>
            <i class="fa-solid fa-arrow-right-to-bracket"></i>
        </button>
    </form>
    <a class="auth-back" href="{{ route($loginRoute) }}"><i class="fa-solid fa-arrow-left"></i> Quay lại đăng nhập</a>
@endsection
