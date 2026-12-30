@extends('layouts.app')
@section('title', 'Đăng nhập tài khoản dự thi')
@section('content')
<style>
.officer-login .submission-container{width:min(520px,calc(100% - 30px))}
.officer-login .submission-grid{grid-template-columns:minmax(0,1fr)}
.officer-login .submission-grid .portal-remember{align-items:center;gap:8px;width:max-content;cursor:pointer}
.officer-login .portal-remember input{width:16px;height:16px;margin:0;padding:0}
.officer-login .step-actions button{width:100%;min-height:44px}
.officer-login .officer-login__register{margin:16px 0 0;color:#475467;font-size:14px;text-align:center}
.officer-login .officer-login__register a{color:#0b3d91;font-weight:800}
.officer-login .officer-login__register a:hover{text-decoration:underline}
.officer-login__success{margin:0 0 16px;padding:12px 14px;border:1px solid #abefc6;border-radius:8px;background:#ecfdf3;color:#067647;font-size:14px}
.password-field{position:relative;display:block}
.password-field input{box-sizing:border-box;width:100%;padding-right:42px!important}
.submission-page .password-field button{position:absolute;top:50%;right:6px;transform:translateY(-50%);width:32px;height:32px;display:grid;place-items:center;padding:0;border:0;background:transparent;color:#667085;cursor:pointer}
.submission-page .password-field button:hover,.submission-page .password-field button:focus-visible{color:#0b3d91}
</style>
<section class="submission-page officer-login">
    <div class="submission-container">
        <header>
            <span>TÀI KHOẢN DỰ THI</span>
            <h1>Đăng nhập tài khoản Cán bộ nộp bài</h1>
            <p>Đăng nhập để xem dự án và tài liệu đã nộp.</p>
        </header>
        @if(session('success'))<p class="officer-login__success" role="status">{{ session('success') }}</p>@endif
        @if($errors->any())<p class="submission-error" role="alert">{{ $errors->first() }}</p>@endif

        <form method="post">
            @csrf
            <fieldset>
                <legend>Thông tin đăng nhập</legend>
                <div class="submission-grid">
                    <label>Email<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" placeholder="VD: email@domain.com" required></label>
                    <label>Mật khẩu<span class="password-field"><input type="password" name="password" autocomplete="current-password" required><button type="button" data-toggle-password aria-label="Hiện mật khẩu" title="Hiện mật khẩu"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span></label>
                    <label class="portal-remember"><input type="checkbox" name="remember"> Ghi nhớ đăng nhập</label>
                    <div class="step-actions"><button type="submit">Đăng nhập</button></div>
                </div>
                <p class="officer-login__register"><a href="{{ route('portal.password.request') }}">Quên mật khẩu?</a></p>
                @if(\App\Support\OfficerPortal::registerEnabled())<p class="officer-login__register">Chưa có tài khoản? <a href="{{ route('portal.register') }}">Đăng ký tài khoản Cán bộ nộp bài</a></p>
                @else<p class="officer-login__register">Chưa có tài khoản? <a href="{{ route('contact') }}">Liên hệ ban tổ chức</a> để được cấp.</p>@endif
            </fieldset>
        </form>
    </div>
</section>
<script>
document.querySelectorAll('[data-toggle-password]').forEach(button => button.addEventListener('click', () => {
    const input = button.parentElement.querySelector('input');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.querySelector('i').className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    const label = show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu';
    button.setAttribute('aria-label', label);
    button.title = label;
}));
</script>
@endsection
