@extends('auth.admin-layout', ['title' => $reset ? 'Đặt lại mật khẩu' : 'Quên mật khẩu'])

@section('content')
    <h2>{{ $reset ? 'Đặt lại mật khẩu' : 'Quên mật khẩu' }}</h2>
    @if ($reset)
        <p>Nếu email thuộc tài khoản quản trị, hệ thống sẽ gửi mã OTP có hiệu lực trong 5 phút.</p>
    @else
        <p>Nhập email quản trị để nhận mã OTP đặt lại mật khẩu.</p>
    @endif

    @if ($errors->any())
        <div class="auth-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form class="auth-form auth-password-reset-form" method="post" action="{{ route($reset ? 'staff.password.reset' : 'staff.password.request') }}">
        @csrf
        @if ($reset)
            <label for="code">Mã OTP</label>
            <div class="auth-input">
                <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required autofocus>
            </div>
            <label for="password">Mật khẩu mới</label>
            <div class="auth-input">
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" aria-describedby="password-rules" required>
            </div>
            <p id="password-rules">Ít nhất 12 ký tự, có chữ hoa, chữ thường, số và ký tự đặc biệt.</p>
            <label for="password_confirmation">Nhập lại mật khẩu mới</label>
            <div class="auth-input">
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
        @else
            <label for="email">Email đăng nhập</label>
            <div class="auth-input">
                <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="190" autocomplete="username" required autofocus>
            </div>
        @endif
        <button class="auth-submit" type="submit">{{ $reset ? 'Đổi mật khẩu' : 'Gửi mã OTP' }}</button>
    </form>

    @if ($reset)
        <a class="auth-back" href="{{ route('staff.password.request') }}">Yêu cầu mã OTP mới</a>
    @endif
    <a class="auth-back" href="{{ route('login') }}">Quay lại đăng nhập</a>
@endsection
