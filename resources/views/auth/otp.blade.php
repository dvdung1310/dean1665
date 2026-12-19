<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Xác thực đăng nhập · Dean1665</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('judge.login-styles')
</head>
<body class="judge-login-page">
<main>
    <section class="judge-login-intro">
        @include('judge.login-logo')
        <div>
            <span>Bảo mật tài khoản</span>
            <h1>Xác thực đăng nhập</h1>
            <p>Bước này giúp bảo vệ tài khoản của bạn. Không chia sẻ mã xác thực hoặc mật khẩu cho người khác.</p>
        </div>
    </section>
    <form method="post" action="{{ route('staff.otp') }}">
        @csrf
        @if ($errors->any())
            <div class="judge-login-error" role="alert">{{ $errors->first() }}</div>
        @endif
        @if ($changePassword)
            <h2>Đặt mật khẩu mới</h2>
            <p>Mật khẩu cần ít nhất 12 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</p>
            <label>Mật khẩu mới<input type="password" name="password" minlength="12" autocomplete="new-password" required autofocus></label>
            <label>Xác nhận mật khẩu mới<input type="password" name="password_confirmation" minlength="12" autocomplete="new-password" required></label>
            <button type="submit">Lưu mật khẩu và đăng nhập</button>
        @else
            <h2>Nhập mã OTP</h2>
            <p>Mã 6 chữ số đã được gửi đến email đăng nhập của bạn và có hiệu lực trong 5 phút.</p>
            <label>Mã OTP<input name="code" autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus></label>
            <button type="submit">Xác thực</button>
        @endif
        <a class="judge-login-back" href="{{ route($loginRoute) }}">Quay lại đăng nhập</a>
    </form>
</main>
</body>
</html>
