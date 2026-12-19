@extends('layouts.app')
@section('title', 'Nộp bài dự thi')
@section('body_class', 'submission-list-body')
@section('content')
<style>
.submission-page .submission-container>header h1{color:#101f3d}
.contest-list{display:flex;flex-wrap:wrap;justify-content:center;gap:18px}
.contest-card{flex:0 1 460px;min-width:0;display:flex;flex-direction:column;overflow:hidden;border:1px solid #cfd9e6!important;border-radius:10px!important;background:#fff;transition:border-color .15s,box-shadow .15s}
.contest-card:hover{border-color:#0b3d91!important;box-shadow:0 8px 24px #0b3d911f}
.contest-card__image{display:grid;place-items:center;height:180px;padding:18px;border-bottom:1px solid #e4eaf2;background:#f8fafc;color:#0b3d91;font-size:44px}
.contest-card__image img{display:block;width:100%;height:144px;object-fit:contain}
.contest-card__body{flex:1;display:flex;flex-direction:column;gap:10px;padding:22px}
.contest-card h2{margin:0;color:#101828;font-size:20px;font-weight:700;line-height:1.35;overflow-wrap:anywhere}
.contest-card p{margin:0;color:#667085;font-size:13px;line-height:1.6}
.contest-card .contest-card__deadline{display:flex;align-items:center;gap:8px;color:#475467;font-size:14px}
.contest-card__deadline i{color:#0b3d91}
.contest-card__deadline b{color:#101828}
.contest-card a{display:flex;align-items:center;justify-content:center;gap:8px;min-height:44px;margin-top:auto;padding:0 16px;border-radius:6px!important;background:#0b3d91;color:#fff;font-size:14px;font-weight:700}
.contest-card a:hover{background:#082f70;color:#fff}
.contest-closed{max-width:760px;margin:0 auto;padding:32px 26px;border:1px solid #cfd9e6!important;border-radius:10px!important;background:#fff;color:#475467;font-size:14px;line-height:1.8;text-align:center}
.contest-closed>i{width:56px;height:56px;display:grid;place-items:center;margin:0 auto 14px;border-radius:50%!important;background:#eaf1fb;color:#0b3d91;font-size:22px}
.contest-closed h1{margin:0 0 12px;color:#101f3d;font-size:26px;line-height:1.35}
.contest-closed p{margin:0}
.contest-closed span{display:block;margin-top:8px}
.contest-closed .contest-closed__unit{color:#101828;font-weight:700}
.contest-closed a{color:#0b3d91;font-weight:700}
</style>
<section class="submission-page">
    <div class="submission-container">
        @if($competitions->isNotEmpty())
            <header>
                <span>NỘP BÀI DỰ THI</span>
                <h1>Cuộc thi đang nhận bài</h1>
                <p>Chọn cuộc thi để gửi dự án của đội thi.</p>
            </header>
            <div class="contest-list">
                @foreach($competitions as $competition)
                    <article class="contest-card">
                        <div class="contest-card__image">
                            @if($competition->image)
                                <img src="{{ $competition->image->url }}" alt="">
                            @else
                                <i class="fa-solid fa-trophy" aria-hidden="true"></i>
                            @endif
                        </div>
                        <div class="contest-card__body">
                            <h2>{{ $competition->name }}</h2>
                            @if($competition->description)<p>{{ Str::limit($competition->description, 180) }}</p>@endif
                            <p class="contest-card__deadline"><i class="fa-regular fa-clock" aria-hidden="true"></i><span>Hạn nộp: <b>{{ $competition->submission_ends_at->format('d/m/Y H:i') }}</b></span></p>
                            <a href="{{ route('submissions.create', $competition) }}">Nộp dự án <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="contest-closed">
                <i class="fa-regular fa-calendar-xmark" aria-hidden="true"></i>
                <h1>ĐÃ HẾT THỜI HẠN NỘP ĐỀ ÁN</h1>
                <p>
                    MỌI THÔNG TIN CẦN HỖ TRỢ, QUÝ ĐƠN VỊ VUI LÒNG LIÊN HỆ:
                    <span class="contest-closed__unit">THƯỜNG TRỰC BTC - VỤ HỌC SINH, SINH VIÊN - BỘ GIÁO DỤC VÀ ĐÀO TẠO</span>
                    <span>ÔNG BÙI TIẾN DŨNG (email: <a href="mailto:btdung@moet.gov.vn">btdung@moet.gov.vn</a> Hotline BTC: <a href="tel:0913459858">091.345.9858</a> )</span>
                </p>
            </div>
        @endif
    </div>
</section>
@endsection
