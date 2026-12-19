@extends('layouts.admin')
@section('title', 'Thông tin cá nhân')
@section('content')
<div class="pf-head">
    <div>
        <h1>Thông tin cá nhân</h1>
        <p>Cập nhật tên, email đăng nhập và mật khẩu của tài khoản.</p>
    </div>
</div>

<form class="pf-form" method="post" action="{{ route('admin.profile.update') }}">
    @csrf @method('put')

    <aside class="pf-summary">
        <div class="pf-avatar">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</div>
        <h2>{{ $user->name }}</h2>
        <p>{{ $user->email }}</p>
        <ul>
            <li><i class="fa-regular fa-calendar"></i><span>Tham gia {{ $user->created_at?->format('d/m/Y') }}</span></li>
            <li><i class="fa-solid fa-clock-rotate-left"></i><span>Cập nhật {{ $user->updated_at?->diffForHumans() }}</span></li>
        </ul>
    </aside>

    <div class="pf-main">
        <section class="pf-card">
            <div class="pf-card-head">
                <span><i class="fa-regular fa-user"></i></span>
                <div><h2>Thông tin tài khoản</h2><p>Thông tin dùng để hiển thị và đăng nhập quản trị.</p></div>
            </div>
            <div class="pf-grid">
                <label class="pf-field @error('name') has-error @enderror">
                    <span>Họ và tên <b>*</b></span>
                    <div class="pf-input"><i class="fa-regular fa-user"></i><input name="name" value="{{ old('name', $user->name) }}" maxlength="120" required placeholder="Nhập họ và tên"></div>
                    @error('name')<small class="pf-error">{{ $message }}</small>@enderror
                </label>
                <label class="pf-field @error('email') has-error @enderror">
                    <span>Email đăng nhập <b>*</b></span>
                    <div class="pf-input"><i class="fa-regular fa-envelope"></i><input type="email" name="email" value="{{ old('email', $user->email) }}" maxlength="180" required placeholder="email@domain.com"></div>
                    @error('email')<small class="pf-error">{{ $message }}</small>@enderror
                </label>
            </div>
        </section>

        <section class="pf-card">
            <div class="pf-card-head">
                <span><i class="fa-solid fa-lock"></i></span>
                <div><h2>Đổi mật khẩu</h2><p>Để trống cả ba ô nếu không muốn thay đổi mật khẩu.</p></div>
            </div>
            <div class="pf-grid">
                <label class="pf-field full @error('current_password') has-error @enderror">
                    <span>Mật khẩu hiện tại</span>
                    <div class="pf-input"><i class="fa-solid fa-key"></i><input type="password" name="current_password" autocomplete="current-password" placeholder="Nhập mật khẩu hiện tại"><button type="button" class="pf-eye" data-pf-eye aria-label="Hiện mật khẩu"><i class="fa-regular fa-eye"></i></button></div>
                    @error('current_password')<small class="pf-error">{{ $message }}</small>@enderror
                </label>
                <label class="pf-field @error('password') has-error @enderror">
                    <span>Mật khẩu mới</span>
                    <div class="pf-input"><i class="fa-solid fa-lock"></i><input type="password" name="password" id="pf-new-password" autocomplete="new-password" minlength="12" placeholder="Tối thiểu 12 ký tự"><button type="button" class="pf-eye" data-pf-eye aria-label="Hiện mật khẩu"><i class="fa-regular fa-eye"></i></button></div>
                    <div class="pf-strength" id="pf-strength" hidden><div><i></i><i></i><i></i><i></i></div><small></small></div>
                    @error('password')<small class="pf-error">{{ $message }}</small>@enderror
                </label>
                <label class="pf-field">
                    <span>Xác nhận mật khẩu mới</span>
                    <div class="pf-input"><i class="fa-solid fa-lock"></i><input type="password" name="password_confirmation" id="pf-confirm-password" autocomplete="new-password" minlength="12" placeholder="Nhập lại mật khẩu mới"><button type="button" class="pf-eye" data-pf-eye aria-label="Hiện mật khẩu"><i class="fa-regular fa-eye"></i></button></div>
                    <small class="pf-match" id="pf-match" hidden></small>
                </label>
                <ul class="pf-rules full">
                    <li><i class="fa-solid fa-circle-info"></i> Tối thiểu 12 ký tự, gồm chữ hoa, chữ thường, số và ký tự đặc biệt.</li>
                </ul>
            </div>
        </section>

        <div class="pf-actions">
            <button type="submit"><i class="fa-regular fa-floppy-disk"></i> Lưu thay đổi</button>
        </div>
    </div>
</form>

<script>
document.querySelectorAll('[data-pf-eye]').forEach(function (btn) {
    btn.addEventListener('click', function (e) {
        e.preventDefault();
        var input = btn.parentNode.querySelector('input');
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        btn.querySelector('i').className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
        input.focus();
    });
});
(function () {
    var pw = document.getElementById('pf-new-password'), cf = document.getElementById('pf-confirm-password');
    var box = document.getElementById('pf-strength'), match = document.getElementById('pf-match');
    var labels = ['Rất yếu', 'Yếu', 'Trung bình', 'Mạnh', 'Rất mạnh'];
    function strength(v) {
        var s = 0;
        if (v.length >= 12) s++;
        if (/[a-z]/.test(v) && /[A-Z]/.test(v)) s++;
        if (/\d/.test(v)) s++;
        if (/[^A-Za-z0-9]/.test(v)) s++;
        return s;
    }
    function update() {
        var v = pw.value;
        box.hidden = !v;
        if (v) { var s = strength(v); box.dataset.level = s; box.querySelector('small').textContent = labels[s]; }
        match.hidden = !cf.value;
        if (cf.value) {
            var ok = cf.value === v;
            match.className = 'pf-match ' + (ok ? 'ok' : 'bad');
            match.innerHTML = ok ? '<i class="fa-solid fa-circle-check"></i> Mật khẩu khớp' : '<i class="fa-solid fa-circle-xmark"></i> Mật khẩu chưa khớp';
        }
    }
    pw.addEventListener('input', update); cf.addEventListener('input', update);
})();
</script>
@endsection
