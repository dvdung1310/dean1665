@extends('layouts.app')
@section('title','Nộp dự án - '.$competition->name)
@section('content')
<style>
.submission-gate{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin-top:8px}
.submission-gate article{display:flex;flex-direction:column;gap:10px;padding:24px;border:1px solid #cfd9e6!important;border-radius:10px!important;background:#fff}
.submission-gate article>i{width:44px;height:44px;display:grid;place-items:center;border-radius:50%!important;background:#eaf1fb;color:#0b3d91;font-size:18px}
.submission-gate h2{margin:0;font-size:18px;color:#101828}
.submission-gate p{margin:0;color:#667085;font-size:13px;line-height:1.6;flex:1}
.submission-gate a{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 16px;border:1px solid #0b3d91!important;border-radius:7px!important;color:#0b3d91;font-size:13px;font-weight:700}
.submission-gate a.primary{background:#0b3d91;color:#fff}
.submission-gate.single{grid-template-columns:minmax(0,520px);justify-content:center}
@media(max-width:750px){.submission-gate{grid-template-columns:1fr}}
</style>
<section class="submission-page"><div class="submission-container">
    <header>
        <span>NỘP BÀI DỰ THI</span>
        <h1>{{ $competition->name }}</h1>
        <p class="submission-deadline"><i class="fa-regular fa-clock"></i> Hạn nộp: {{ $competition->submission_ends_at->format('d/m/Y H:i') }}</p>
    </header>
    @php($canLogin = \App\Support\OfficerPortal::loginEnabled())
    @php($canRegister = \App\Support\OfficerPortal::registerEnabled())
    @if($canLogin || $canRegister)
    <p class="step-help" style="text-align:center">{{ $canLogin ? 'Vui lòng đăng nhập tài khoản cán bộ nộp bài để nộp dự án.' : 'Vui lòng đăng ký tài khoản cán bộ nộp bài để nộp dự án.' }}</p>
    <div @class(['submission-gate', 'single' => ! ($canLogin && $canRegister)])>
        @if($canLogin)
        <article>
            <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
            <h2>Đã có tài khoản</h2>
            <p>Đăng nhập bằng email và mật khẩu của cán bộ nộp bài, sau đó điền thông tin dự án.</p>
            <a class="primary" href="{{ route('portal.login') }}">Đăng nhập</a>
        </article>
        @endif
        @if($canRegister)
        <article>
            <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
            <h2>{{ $canLogin ? 'Chưa có tài khoản' : 'Đăng ký tài khoản Cán bộ nộp bài' }}</h2>
            <p>Đăng ký thông tin cán bộ nộp bài, đối tượng dự thi, đơn vị và công văn cử dự thi. Thông tin này được dùng lại cho các lần nộp sau.</p>
            <a @class(['primary' => ! $canLogin]) href="{{ route('portal.register', ['cuoc-thi' => $competition->slug]) }}">Đăng ký tài khoản Cán bộ nộp bài</a>
        </article>
        @endif
    </div>
    @else
    <p class="step-help" style="text-align:center">Hệ thống tạm thời chưa mở đăng ký và đăng nhập tài khoản cán bộ nộp bài. Vui lòng quay lại sau.</p>
    @endif
</div></section>
@endsection
