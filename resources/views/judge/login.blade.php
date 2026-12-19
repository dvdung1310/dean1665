<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Đăng nhập cán bộ chấm thi</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
    @include('judge.login-styles')
</head>
<body class="judge-login-page">
<main>
    <section class="judge-login-intro">
        @include('judge.login-logo')
        <div>
            <span>Cổng chấm thi</span>
            <h1>Đăng nhập cán&nbsp;bộ&nbsp;chấm&nbsp;thi</h1>
            <p>Truy cập các dự án đã được ban tổ chức phân công và thực hiện chấm điểm theo từng vòng thi.</p>
        </div>
        <ul>
            <li><i class="fa-regular fa-folder-open" aria-hidden="true"></i> Xem hồ sơ dự án được phân công</li>
            <li><i class="fa-solid fa-list-check" aria-hidden="true"></i> Chấm điểm theo tiêu chí từng vòng</li>
        </ul>
    </section>
    <form method="post" action="{{ route('judge.login') }}">
        @csrf
        <h2>Đăng nhập</h2>
        <p>Sử dụng tài khoản cán bộ chấm thi được cấp.</p>
        @if($errors->any())<div class="judge-login-error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $errors->first() }}</div>@endif
        <label>Email<input type="email" name="email" value="{{ old('email') }}" placeholder="VD: email@domain.com" autocomplete="username" required autofocus></label>
        <label>Mật khẩu<input type="password" name="password" placeholder="Nhập mật khẩu" autocomplete="current-password" required></label>
        <button type="submit">Đăng nhập <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
        <a class="judge-login-back" href="{{ route('home') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Quay lại website</a>
    </form>
</main>
</body>
</html>
