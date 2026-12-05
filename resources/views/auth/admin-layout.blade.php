<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · Dean1665</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-body">
<main class="auth-shell">
    <section class="auth-intro" aria-label="Giới thiệu hệ thống quản trị">
        <a class="auth-brand" href="{{ route('home') }}"><span class="auth-brand-mark"><i class="fa-solid fa-d"></i></span><span><b>DEAN1665</b><small>Hệ thống quản trị nội dung</small></span></a>
        <div class="auth-intro-copy">
            <p class="auth-kicker">CỔNG QUẢN TRỊ DEAN1665</p>
            <h1>Quản lý tập trung,<br>vận hành hiệu quả.</h1><p>Quản lý nội dung, hồ sơ dự án và dữ liệu cuộc thi trên một nền tảng an toàn, thống nhất.</p>
        </div>
        <div class="auth-intro-footer"><span></span><span></span><small>© {{ date('Y') }} Dean1665</small></div>
        <div class="auth-rings" aria-hidden="true"></div>
    </section>
    <section class="auth-form-side"><div class="auth-form-wrap">
        <div class="auth-mobile-brand"><span class="auth-brand-mark"><i class="fa-solid fa-d"></i></span><b>DEAN1665</b></div>
        @yield('content')
    </div></section>
</main>
@yield('scripts')
</body>
</html>
