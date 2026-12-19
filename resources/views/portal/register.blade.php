@extends('layouts.app')
@section('title', 'Đăng ký tài khoản dự thi')
@section('content')
<link rel="stylesheet" href="{{ asset('css/audience-institution.css').'?v='.filemtime(public_path('css/audience-institution.css')) }}">
<style>
.officer-file{grid-column:1/-1;display:flex;flex-direction:column;gap:6px;color:#344054;font-size:12px;font-weight:700}
.officer-file small{font-weight:500;color:#667085}
.password-field{position:relative;display:block}
.password-field input{box-sizing:border-box;width:100%;padding-right:42px!important}
.submission-page .password-field button{position:absolute;top:50%;right:6px;transform:translateY(-50%);width:32px;height:32px;display:grid;place-items:center;padding:0;border:0;background:transparent;color:#667085;cursor:pointer}
.submission-page .password-field button:hover,.submission-page .password-field button:focus-visible{color:#0b3d91}
</style>
<section class="submission-page">
    <div class="submission-container">
        <header>
            <span>TÀI KHOẢN DỰ THI</span>
            <h1>Đăng ký tài khoản Cán bộ nộp bài</h1>
            @if(\App\Support\OfficerPortal::loginEnabled())<p>Đã có tài khoản? <a href="{{ route('portal.login') }}">Đăng nhập</a></p>@endif
        </header>
        @if($errors->any())<p class="submission-error" role="alert">{{ $errors->first() }}</p>@endif

        <form method="post" action="{{ route('portal.register') }}" enctype="multipart/form-data" novalidate>
            @csrf
            <input type="hidden" name="competition" value="{{ old('competition', $competition?->slug) }}">
            <fieldset>
                <legend><b>01</b> Thông tin cán bộ nộp bài</legend>
                <div class="submission-grid">
                    <label>Họ và tên *<input name="name" value="{{ old('name') }}" maxlength="150" placeholder="VD: Nguyễn Văn A" required></label>
                    <label>Chức vụ *<input name="position" value="{{ old('position') }}" maxlength="150" placeholder="VD: Phó trưởng phòng CTSV" required></label>
                    <label>SĐT liên hệ *<input type="tel" inputmode="numeric" name="phone" value="{{ old('phone') }}" pattern="0[0-9]{9}" maxlength="10" placeholder="VD: 0912345678" title="Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0" required></label>
                    <label>Email liên hệ (dùng để đăng nhập) *<input type="email" name="email" value="{{ old('email') }}" maxlength="190" placeholder="VD: email@domain.com" required></label>
                    <label>Mật khẩu *<span class="password-field"><input type="password" name="password" minlength="6" autocomplete="new-password" required><button type="button" data-toggle-password aria-label="Hiện mật khẩu" title="Hiện mật khẩu"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span></label>
                    <label>Nhập lại mật khẩu *<span class="password-field"><input type="password" name="password_confirmation" minlength="6" autocomplete="new-password" required><button type="button" data-toggle-password aria-label="Hiện mật khẩu" title="Hiện mật khẩu"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span></label>
                    @if($competition)
                        @include('competitions.audience-institution-fields', ['chosenAudienceIds'=>[], 'institutionId'=>null, 'provinceId'=>null])
                    @endif
                    <label class="officer-file">Công văn cử dự thi *
                        <input type="file" name="registration_letter" accept=".pdf" required>
                        <small>Một bản PDF ký số hoặc bản quét có chữ ký, dấu; tối đa 50 MB. Công văn được lưu theo cán bộ và dùng lại khi nộp bài.</small>
                    </label>
                </div>
            </fieldset>
            <div class="step-actions right"><button type="submit">Đăng ký và tiếp tục nộp bài</button></div>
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
@if($competition)
<script src="{{ asset('js/audience-institution.js').'?v='.filemtime(public_path('js/audience-institution.js')) }}"></script>
@endif
@endsection
