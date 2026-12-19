@extends('layouts.judge')
@section('title', 'Tài khoản của tôi')
@section('content')
@php
    $initials = collect(preg_split('/\s+/u', trim($judge->name)))->filter()->map(fn ($word) => mb_substr($word, 0, 1))->take(-2)->implode('');
@endphp
<a class="judge-back" href="{{ route('judge.projects') }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Dự án được phân công</a>
<div class="jp-head">
    <span>CÁN BỘ CHẤM THI</span>
    <h1>Tài khoản của tôi</h1>
    <p>Cập nhật thông tin cá nhân, email đăng nhập và mật khẩu.</p>
</div>

<div class="jp-layout">
    <aside class="jp-side">
        <section class="jp-card jp-identity">
            <div class="jp-avatar" aria-hidden="true">{{ mb_strtoupper($initials ?: '?') }}</div>
            <h2>{{ $judge->name }}</h2>
            <p>{{ $judge->email }}</p>
            <dl>
                <div><dt>Vai trò</dt><dd>Cán bộ chấm thi</dd></div>
                <div><dt>Tạo tài khoản</dt><dd>{{ $judge->created_at?->format('d/m/Y') ?? '—' }}</dd></div>
                <div><dt>Cuộc thi tham gia</dt><dd>{{ $involvements->count() }}</dd></div>
            </dl>
        </section>

        <section class="jp-card">
            <h3><i class="fa-solid fa-trophy" aria-hidden="true"></i> Cuộc thi đang tham gia</h3>
            @forelse($involvements as $involvement)
                <article class="jp-competition">
                    <a href="{{ route('judge.competition.projects', $involvement->competition) }}"><b>{{ $involvement->competition->name }}</b><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                    <div class="jp-stats">
                        <span><b>{{ $involvement->semifinal }}</b> dự án bán kết</span>
                        <span><b>{{ $involvement->final }}</b> dự án chung kết</span>
                    </div>
                    @if($involvement->panels->isNotEmpty())
                        <div class="jp-panels">
                            @foreach($involvement->panels as $membership)
                                <span @class(['jp-role', $membership->role])>{{ $membership->roleLabel() }} · {{ $membership->panel->name }}</span>
                            @endforeach
                        </div>
                    @endif
                </article>
            @empty
                <p class="jp-empty">Bạn chưa được thêm vào cuộc thi nào.</p>
            @endforelse
        </section>
    </aside>

    <form class="jp-main" method="post" action="{{ route('judge.profile.update') }}" novalidate>
        @csrf
        @method('put')
        <section class="jp-card">
            <header><span class="jp-icon"><i class="fa-regular fa-id-card" aria-hidden="true"></i></span><div><h3>Thông tin cá nhân</h3><p>Họ tên hiển thị với Ban Tổ chức và trong các tổ chấm thi.</p></div></header>
            <div class="jp-fields">
                <label><span>Họ và tên <b>*</b></span>
                    <input name="name" value="{{ old('name', $judge->name) }}" maxlength="150" autocomplete="name" required>
                    @error('name')<small class="jp-error">{{ $message }}</small>@enderror
                </label>
                <label><span>Email đăng nhập <b>*</b></span>
                    <input type="email" name="email" value="{{ old('email', $judge->email) }}" maxlength="190" autocomplete="username" required>
                    @error('email')<small class="jp-error">{{ $message }}</small>@enderror
                </label>
            </div>
        </section>

        <section class="jp-card">
            <header><span class="jp-icon"><i class="fa-solid fa-key" aria-hidden="true"></i></span><div><h3>Đổi mật khẩu</h3><p>Nhập mật khẩu hiện tại khi đổi email hoặc mật khẩu. Để trống mật khẩu mới nếu muốn giữ mật khẩu đang dùng.</p></div></header>
            <label class="jp-full"><span>Mật khẩu hiện tại</span>
                <span class="jp-password"><input type="password" name="current_password" autocomplete="current-password"><button type="button" data-toggle-password aria-label="Hiện mật khẩu"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span>
                @error('current_password')<small class="jp-error">{{ $message }}</small>@enderror
            </label>
            <div class="jp-fields">
                <label><span>Mật khẩu mới</span>
                    <span class="jp-password"><input type="password" name="password" minlength="12" autocomplete="new-password"><button type="button" data-toggle-password aria-label="Hiện mật khẩu"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span>
                    @error('password')<small class="jp-error">{{ $message }}</small>@enderror
                </label>
                <label><span>Xác nhận mật khẩu mới</span>
                    <span class="jp-password"><input type="password" name="password_confirmation" minlength="12" autocomplete="new-password"><button type="button" data-toggle-password aria-label="Hiện mật khẩu"><i class="fa-regular fa-eye" aria-hidden="true"></i></button></span>
                </label>
            </div>
            <ul class="jp-rules">
                <li><i class="fa-solid fa-check" aria-hidden="true"></i> Tối thiểu 12 ký tự</li>
                <li><i class="fa-solid fa-check" aria-hidden="true"></i> Có chữ hoa và chữ thường</li>
                <li><i class="fa-solid fa-check" aria-hidden="true"></i> Có số và ký tự đặc biệt</li>
            </ul>
        </section>

        <div class="jp-actions">
            <a href="{{ route('judge.projects') }}">Hủy</a>
            <button class="judge-profile__save" type="submit"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Lưu thay đổi</button>
        </div>
    </form>
</div>

<style>
.jp-head{margin:6px 0 18px}
.jp-head span{color:#0b3d91;font-size:12px;font-weight:800;letter-spacing:.08em}
.jp-head h1{margin:4px 0 4px;color:#101828;font-size:26px;font-weight:800}
.jp-head p{margin:0;color:#667085;font-size:14px}
.jp-layout{display:grid;grid-template-columns:minmax(0,340px) minmax(0,1fr);gap:18px;align-items:start}
.jp-side,.jp-main{display:grid;gap:16px;min-width:0}
.jp-card{min-width:0;padding:20px;border:1px solid #dbe3ed!important;border-radius:12px!important;background:#fff;box-shadow:0 1px 2px #1018280d}
.jp-card>header{display:flex;gap:12px;margin-bottom:16px}
.jp-card>header h3,.jp-card>h3{margin:0;color:#101828;font-size:16px;font-weight:800}
.jp-card>h3{display:flex;align-items:center;gap:8px;margin-bottom:12px}
.jp-card>h3 i{color:#0b3d91}
.jp-card>header p{margin:3px 0 0;color:#667085;font-size:13px;line-height:1.5}
.jp-icon{display:grid;place-items:center;flex:0 0 40px;height:40px;border-radius:10px!important;background:#eef3fb;color:#0b3d91;font-size:17px}
.jp-identity{text-align:center;background:linear-gradient(180deg,#f2f6fd 0,#fff 96px)}
.jp-avatar{display:grid;place-items:center;width:84px;height:84px;margin:4px auto 12px;border:4px solid #fff!important;border-radius:50%!important;background:#0b3d91;color:#fff;font-size:28px;font-weight:800;box-shadow:0 4px 14px #0b3d9133}
.jp-identity h2{margin:0;color:#101828;font-size:19px;font-weight:800}
.jp-identity>p{margin:3px 0 16px;color:#475467;font-size:13.5px;overflow-wrap:anywhere}
.jp-identity dl{display:grid;gap:0;margin:0;border-top:1px solid #eef1f5!important;text-align:left}
.jp-identity dl div{display:flex;justify-content:space-between;gap:10px;padding:9px 0;border-bottom:1px solid #eef1f5!important;font-size:13px}
.jp-identity dl div:last-child{border-bottom:0!important}
.jp-identity dt{color:#667085}
.jp-identity dd{margin:0;color:#101828;font-weight:700}
.jp-competition{padding:12px 0;border-top:1px solid #eef1f5!important}
.jp-competition:first-of-type{border-top:0!important;padding-top:0}
.jp-competition>a{display:flex;align-items:center;justify-content:space-between;gap:8px;color:#0b3d91;font-size:14px}
.jp-competition>a i{font-size:11px}
.jp-stats{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.jp-stats span{padding:3px 9px;border-radius:999px!important;background:#f2f4f7;color:#475467;font-size:12px}
.jp-stats b{color:#101828}
.jp-panels{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
.jp-role{padding:3px 9px;border-radius:999px!important;background:#f2f4f7;color:#344054;font-size:12px;font-weight:600}
.jp-role.leader{background:#0b3d91;color:#fff}
.jp-role.deputy{background:#dbe7fb;color:#0b3d91}
.jp-empty{margin:0;color:#667085;font-size:13px}
.jp-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.jp-main label{display:grid;gap:6px;color:#344054;font-size:13px;font-weight:700}
.jp-main label b{color:#d92d20}
.jp-full{margin-bottom:14px}
.jp-main input{box-sizing:border-box;width:100%;min-width:0;height:42px;padding:0 12px;border:1px solid #cfd9e6!important;border-radius:8px!important;background:#fff;font:inherit;font-weight:500;color:#101828}
.jp-main input:focus{border-color:#0b3d91!important;outline:0;box-shadow:0 0 0 3px #0b3d9122}
.jp-password{position:relative;display:block}
.jp-password input{padding-right:42px}
.jp-password button{position:absolute;top:50%;right:6px;display:grid;place-items:center;width:32px;height:32px;border:0!important;border-radius:6px!important;background:transparent;color:#667085;cursor:pointer;transform:translateY(-50%)}
.jp-password button:hover{background:#f2f4f7;color:#0b3d91}
.jp-error{color:#b42318;font-size:12px;font-weight:600}
.jp-rules{display:flex;flex-wrap:wrap;gap:8px 16px;margin:14px 0 0;padding:10px 12px;border-radius:8px!important;background:#f8fafc;list-style:none;color:#475467;font-size:12.5px}
.jp-rules i{color:#079455;margin-right:4px}
.jp-actions{display:flex;justify-content:flex-end;gap:10px}
.jp-actions a{display:inline-flex;align-items:center;padding:0 18px;height:42px;border:1px solid #d0d9e6!important;border-radius:8px!important;background:#fff;color:#344054;font-weight:700;font-size:14px}
.jp-actions .judge-profile__save{display:inline-flex;align-items:center;gap:8px;height:42px;padding:0 20px;border-radius:8px!important;font-size:14px}
@media(max-width:900px){.jp-layout{grid-template-columns:minmax(0,1fr)}}
@media(max-width:560px){.jp-fields{grid-template-columns:minmax(0,1fr)}.jp-actions{flex-direction:column-reverse}.jp-actions>*{justify-content:center}}
</style>
<script>
document.querySelectorAll('[data-toggle-password]').forEach(button => button.addEventListener('click', () => {
    const input = button.previousElementSibling;
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
    button.querySelector('i').className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
}));
</script>
@endsection
