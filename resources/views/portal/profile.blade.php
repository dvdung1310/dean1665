@extends('layouts.app')
@section('title', 'Thông tin cán bộ')
@section('content')
<link rel="stylesheet" href="{{ asset('css/audience-institution.css').'?v='.filemtime(public_path('css/audience-institution.css')) }}">
<style>
.officer-letter{display:flex;flex-wrap:wrap;align-items:center;gap:8px 14px;padding:10px 12px;border:1px solid #dbe3ed!important;border-radius:8px!important;background:#f8fafc;font-size:12px}
.officer-letter a{color:#0b3d91;font-weight:700}
.officer-letter i{color:#d92d20}
.officer-file{grid-column:1/-1;display:flex;flex-direction:column;gap:6px;color:#344054;font-size:12px;font-weight:700}
.officer-file small{font-weight:500;color:#667085}
</style>
<section class="submission-page">
    <div class="submission-container">
        <header>
            <span>TÀI KHOẢN DỰ THI</span>
            <h1>Thông tin cán bộ nộp bài</h1>
            <p>Thông tin này được dùng khi nộp bài và hiển thị trên các dự án của bạn.</p>
        </header>
        <a class="portal-back" href="{{ route('portal.projects') }}">Quay lại danh sách dự án</a>
        @if(session('success'))<p class="pt-flash success" role="status"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</p>@endif
        @if($errors->any())<p class="submission-error" role="alert">{{ $errors->first() }}</p>@endif

        <form method="post" action="{{ route('portal.profile.update') }}" enctype="multipart/form-data" novalidate>
            @csrf
            @method('put')
            <fieldset>
                <legend>Thông tin liên hệ</legend>
                <div class="submission-grid">
                    <label>Họ và tên *<input name="name" value="{{ old('name', $account->name) }}" maxlength="150" required></label>
                    <label>Chức vụ *<input name="position" value="{{ old('position', $account->position) }}" maxlength="150" placeholder="VD: Phó trưởng phòng CTSV" required></label>
                    <label>SĐT liên hệ *<input type="tel" inputmode="numeric" name="phone" value="{{ old('phone', $account->phone) }}" pattern="0[0-9]{9}" maxlength="10" title="Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0" required></label>
                    <label>Email liên hệ (dùng để đăng nhập) *<input type="email" name="email" value="{{ old('email', $account->email) }}" maxlength="190" required></label>
                </div>
                <p class="step-help">Đổi số điện thoại không làm thay đổi mật khẩu đăng nhập.</p>
            </fieldset>

            <fieldset>
                <legend>Đối tượng &amp; đơn vị dự thi</legend>
                @if($competition)
                    <p class="step-help">Áp dụng cho các lần nộp bài tiếp theo. Dự án đã nộp giữ nguyên đối tượng và đơn vị lúc nộp.</p>
                    <div class="submission-grid">
                        @include('competitions.audience-institution-fields', ['chosenAudienceIds'=>$audienceIds, 'institutionId'=>$institutionId, 'provinceId'=>null])
                    </div>
                @else
                    <p class="step-help">Chưa có cuộc thi nào để chọn đối tượng và đơn vị.</p>
                @endif
            </fieldset>

            <fieldset>
                <legend>Công văn cử dự thi</legend>
                <div class="submission-grid">
                    @if($hasLetter)
                        <div class="officer-letter" style="grid-column:1/-1">
                            <i class="fa-regular fa-file-pdf" aria-hidden="true"></i>
                            <b>{{ $account->registration_letter_name }}</b>
                            <a href="{{ route('portal.profile.letter') }}" target="_blank" rel="noopener">Xem</a>
                            <a href="{{ route('portal.profile.letter', ['download' => 1]) }}">Tải về</a>
                        </div>
                    @endif
                    <label class="officer-file">{{ $hasLetter ? 'Thay công văn' : 'Tải lên công văn' }}
                        <input type="file" name="registration_letter" accept=".pdf">
                        <small>Một bản PDF ký số hoặc bản quét có chữ ký, dấu; tối đa 50 MB. Công văn này được dùng lại khi nộp bài mới.</small>
                    </label>
                </div>
            </fieldset>

            <div class="step-actions right"><button type="submit">Lưu thông tin</button></div>
        </form>
    </div>
</section>
@if($competition)
<script src="{{ asset('js/audience-institution.js').'?v='.filemtime(public_path('js/audience-institution.js')) }}"></script>
@endif
@endsection
