@extends('layouts.app')
@section('title', $reset ? 'Đặt lại mật khẩu' : 'Quên mật khẩu')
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
            <h1>{{ $reset ? 'Đặt lại mật khẩu' : 'Quên mật khẩu' }}</h1>
            <p>{{ $reset ? 'Nếu email thuộc tài khoản cán bộ nộp bài, hệ thống đã gửi mã OTP có hiệu lực trong 5 phút. Hãy kiểm tra cả hộp thư rác.' : 'Nhập email đăng nhập để nhận mã OTP đặt lại mật khẩu.' }}</p>
        </header>
        @if($errors->any())<p class="submission-error" role="alert">{{ $errors->first() }}</p>@endif

        <form method="post" action="{{ route($reset ? 'portal.password.reset' : 'portal.password.request') }}">
            @csrf
            <fieldset>
                <legend>{{ $reset ? 'Mã OTP và mật khẩu mới' : 'Email đăng nhập' }}</legend>
                <div class="submission-grid">
                    @if($reset)
                    <label>Mã OTP *<input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" placeholder="Nhập 6 chữ số" required autofocus></label>
                    <label>Mật khẩu mới (ít nhất 6 ký tự) *<span class="password-field"><input type="password" name="password" minlength="6" maxlength="100" autocomplete="new-password" required><button type="button" data-toggle-password aria-label="Hiện mật khẩu" title="Hiện mật khẩu"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span></label>
                    <label>Nhập lại mật khẩu mới *<span class="password-field"><input type="password" name="password_confirmation" minlength="6" maxlength="100" autocomplete="new-password" required><button type="button" data-toggle-password aria-label="Hiện mật khẩu" title="Hiện mật khẩu"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span></label>
                    @else
                    <label>Email *<input type="email" name="email" value="{{ old('email') }}" maxlength="190" autocomplete="username" placeholder="VD: email@domain.com" required autofocus></label>
                    @endif
                    <div class="step-actions"><button type="submit">{{ $reset ? 'Đổi mật khẩu' : 'Gửi mã OTP' }}</button></div>
                </div>
                @if($reset)<p class="officer-login__register">Chưa nhận được mã? <a href="{{ route('portal.password.request') }}">Gửi lại mã OTP</a></p>@endif
                <p class="officer-login__register"><a href="{{ route('portal.login') }}">Quay lại đăng nhập</a></p>
            </fieldset>
        </form>
    </div>
</section>
@if($reset)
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
@endif
@endsection
