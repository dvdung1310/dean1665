@extends('layouts.app')
@section('title', 'Nộp công văn cử dự thi')
@section('content')
<style>
.officer-letter-step .submission-container{width:min(620px,calc(100% - 30px))}
.officer-letter-step .submission-grid{grid-template-columns:minmax(0,1fr)}
.officer-letter-step small{font-weight:500;color:#667085}
.officer-letter-step__links{display:flex;flex-wrap:wrap;justify-content:center;gap:8px 20px;margin-top:16px;font-size:13px}
.officer-letter-step__links a{color:#0b3d91;font-weight:700}
</style>
<section class="submission-page officer-letter-step">
    <div class="submission-container">
        <header>
            <span>TÀI KHOẢN DỰ THI</span>
            <h1>Nộp công văn cử dự thi</h1>
            <p>Xin chào, <b>{{ $account->name }}</b>@if($account->unit) ({{ $account->unit }})@endif. Tài khoản chưa có công văn. Vui lòng nộp công văn trước khi nộp bài dự thi.</p>
        </header>
        @if($errors->any())<p class="submission-error" role="alert">{{ $errors->first() }}</p>@endif
        <form method="post" action="{{ route('portal.letter.store') }}" enctype="multipart/form-data">
            @csrf
            @method('put')
            <fieldset>
                <legend>Công văn cử dự thi</legend>
                <div class="submission-grid">
                    <label>Chọn tệp công văn *
                        <input type="file" name="registration_letter" accept=".pdf" required>
                        <small>Một bản PDF ký số hoặc bản quét có chữ ký, dấu; tối đa 50 MB. Chỉ cần nộp một lần, công văn được dùng cho mọi dự án bạn nộp.</small>
                    </label>
                    <div class="step-actions"><button type="submit">Nộp công văn và tiếp tục</button></div>
                </div>
            </fieldset>
        </form>
        <nav class="officer-letter-step__links"><a href="{{ route('portal.projects') }}">Dự án của tôi</a><a href="{{ route('portal.profile') }}">Thông tin cán bộ</a></nav>
    </div>
</section>
@endsection
