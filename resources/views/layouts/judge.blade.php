<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Chấm thi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/judge-profile.css') }}">
    <link rel="stylesheet" href="{{ asset('css/judge-responsive.css').'?v='.filemtime(public_path('css/judge-responsive.css')) }}">
</head>
<body class="judge-body">
    <header class="judge-topbar">
        <a href="{{ route('home') }}"><b>Dean1665</b><span>Cổng cán bộ chấm thi</span></a>
        <div class="judge-topbar-actions">
            <a class="judge-account-link" href="{{ route('judge.profile.edit') }}" @if(request()->routeIs('judge.profile.*')) aria-current="page" @endif>
                <i class="fa-regular fa-user" aria-hidden="true"></i>
                <span><b>Tài khoản của tôi</b><small>{{ auth()->user()->name }}</small></span>
            </a>
            <form method="post" action="{{ route('judge.logout') }}">@csrf<button>Đăng xuất</button></form>
        </div>
    </header>
    <main class="judge-main">
        @if(session('success'))<div class="judge-flash" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> {{ session('success') }}</div>@endif
        @if($errors->any())<div class="judge-flash error" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i> {{ $errors->first() }}</div>@endif
        @yield('content')
    </main>
</body>
</html>
