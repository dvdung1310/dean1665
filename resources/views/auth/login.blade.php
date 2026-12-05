@extends('auth.admin-layout', ['title' => 'Đăng nhập quản trị'])

@section('content')
        <span class="auth-form-icon"><i class="fa-solid fa-lock"></i></span><h2>Chào mừng trở lại</h2><p>Đăng nhập bằng tài khoản quản trị được cấp.</p>
        @if (session('password_reset_status'))
            <p role="status">{{ session('password_reset_status') }}</p>
        @endif
        @if ($errors->any())
            <div class="auth-error" role="alert"><i class="fa-solid fa-circle-exclamation"></i><span>{{ $errors->first() }}</span></div>
        @endif
        <form class="auth-form" method="post" action="{{ route('login') }}">@csrf
            <label for="email">Email đăng nhập</label><div class="auth-input {{ $errors->has('email') ? 'has-error' : '' }}"><i class="fa-regular fa-envelope"></i><input id="email" type="email" name="email" value="{{ old('email') }}" placeholder="admin@dean1665.vn" required autofocus autocomplete="username"></div>
            <label for="password">Mật khẩu</label><div class="auth-input"><i class="fa-solid fa-lock"></i><input id="password" type="password" name="password" placeholder="Nhập mật khẩu" required autocomplete="current-password"><button type="button" class="auth-password-toggle" aria-label="Hiện mật khẩu" data-password-toggle><i class="fa-regular fa-eye"></i></button></div>
            <button class="auth-submit" type="submit"><span>Đăng nhập</span><i class="fa-solid fa-arrow-right-to-bracket"></i></button>
        </form>
        <a class="auth-back" href="{{ route('staff.password.request') }}">Quên mật khẩu?</a>
        <div class="auth-help"><i class="fa-solid fa-shield-halved"></i><span>Chỉ dành cho người dùng được cấp quyền.<br>Liên hệ quản trị viên nếu bạn cần hỗ trợ.</span></div>
        <a class="auth-back" href="{{ route('home') }}"><i class="fa-solid fa-arrow-left"></i> Quay lại trang chủ</a>
@endsection

@section('scripts')
<script>document.querySelector('[data-password-toggle]')?.addEventListener('click',function(){const input=document.getElementById('password'),visible=input.type==='text';input.type=visible?'password':'text';this.setAttribute('aria-label',visible?'Hiện mật khẩu':'Ẩn mật khẩu');this.querySelector('i').className=visible?'fa-regular fa-eye':'fa-regular fa-eye-slash'});</script>
@endsection
