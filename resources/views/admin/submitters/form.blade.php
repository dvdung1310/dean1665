@extends('layouts.admin')
@section('title', $submitter->exists ? 'Sửa tài khoản cán bộ nộp bài' : 'Tạo tài khoản cán bộ nộp bài')
@section('content')
<link rel="stylesheet" href="{{ asset('css/audience-institution.css').'?v='.filemtime(public_path('css/audience-institution.css')) }}">
<style>
.submitter-edit-grid select{width:100%;height:42px;padding:0 11px;border:1px solid #cfd9e6!important;border-radius:7px!important;background:#fff;font:13px Manrope,sans-serif}
.submitter-edit-grid .audience-picker{grid-column:1/-1}
.submitter-edit-grid .audience-chip{flex-direction:row}
.submitter-edit-grid .audience-chip input{width:auto;height:auto}
.submitter-edit-grid label[hidden],.submitter-edit-grid div[hidden]{display:none!important}
.submitter-edit-note{margin:0;color:#667085;font-size:12px;line-height:1.55}
</style>
<div class="submitter-edit-head"><div><h1>{{ $submitter->exists ? $submitter->name : 'Tạo tài khoản cán bộ nộp bài' }}</h1><p>{{ $submitter->exists ? 'Cập nhật thông tin đăng nhập và hồ sơ cán bộ nộp bài.' : 'Tài khoản dành cho một Sở hoặc một trường. Cán bộ tự nộp công văn sau khi đăng nhập.' }}</p></div><a href="{{ route('admin.submitters.index') }}"><i class="fa-solid fa-arrow-left"></i> Danh sách tài khoản</a></div>
<form class="submitter-edit-layout" method="post" action="{{ $submitter->exists ? route('admin.submitters.update', $submitter) : route('admin.submitters.store') }}">
@csrf
@if($submitter->exists) @method('put') @endif
<section class="submitter-edit-main">
    <header><h2>Thông tin cán bộ</h2><p>Email dùng để đăng nhập.</p></header>
    <div class="submitter-edit-grid">
        <label>Họ và tên *<input name="name" value="{{ old('name', $submitter->name) }}" maxlength="150" required></label>
        <label>Chức vụ{{ $submitter->exists ? '' : ' *' }}<input name="position" value="{{ old('position', $submitter->position) }}" maxlength="150" @required(!$submitter->exists)></label>
        <label>Email *<input type="email" name="email" value="{{ old('email', $submitter->email) }}" maxlength="190" autocomplete="off" required></label>
        <label>Số điện thoại *<input type="tel" inputmode="numeric" name="phone" value="{{ old('phone', $submitter->phone) }}" pattern="0[0-9]{9}" maxlength="10" title="Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0" required></label>
        @if($submitter->unit)
            <p class="submitter-edit-note full">Đơn vị đang lưu: <b>{{ collect([$submitter->unit, $submitter->unit_province])->filter()->unique()->implode(', ') }}</b>@if($submitter->audiences) · {{ implode(', ', $submitter->audiences) }}@endif</p>
        @endif
        @if($competition)
            @include('competitions.audience-institution-fields', ['chosenAudienceIds' => $audienceIds, 'institutionId' => $institutionId, 'provinceId' => null])
        @else
            <p class="submitter-edit-note full">Chưa có cuộc thi nào để chọn đối tượng và đơn vị. Có thể bổ sung sau.</p>
        @endif
    </div>
</section>
<aside class="submitter-edit-password">
    <div class="submitter-password-icon"><i class="fa-solid fa-key"></i></div>
    <h2>{{ $submitter->exists ? 'Đặt lại mật khẩu' : 'Mật khẩu đăng nhập' }}</h2>
    <p>{{ $submitter->exists ? 'Để trống nếu không muốn thay đổi mật khẩu hiện tại.' : 'Ít nhất 6 ký tự. Hãy gửi email và mật khẩu này cho cán bộ.' }}</p>
    <label>Mật khẩu{{ $submitter->exists ? ' mới' : ' *' }}<input type="password" name="password" minlength="6" maxlength="100" autocomplete="new-password" @required(!$submitter->exists)></label>
    <label>Nhập lại mật khẩu{{ $submitter->exists ? '' : ' *' }}<input type="password" name="password_confirmation" minlength="6" maxlength="100" autocomplete="new-password" @required(!$submitter->exists)></label>
</aside>
<div class="submitter-edit-actions"><a href="{{ route('admin.submitters.index') }}">Hủy</a><button><i class="fa-regular fa-floppy-disk"></i> {{ $submitter->exists ? 'Lưu thay đổi' : 'Tạo tài khoản' }}</button></div>
</form>
@if($competition)
<script src="{{ asset('js/audience-institution.js').'?v='.filemtime(public_path('js/audience-institution.js')) }}"></script>
@endif
@endsection
