@extends('layouts.app') @section('title','Nộp bài dự thi') @section('body_class','submission-list-body') @section('content')
<section class="submit-list">
    <div class="container">
        @if($competitions->isNotEmpty())
            <header class="submit-list__header">
                <h1>Cuộc thi đang nhận bài</h1>
                <p>Chọn cuộc thi để gửi dự án của đội thi.</p>
            </header>
        @endif

        <div>
            @forelse($competitions as $competition)
                <article>
                    @if($competition->image)
                        <img src="{{ $competition->image->url }}" alt="">
                    @endif
                    <section>
                        <h2>{{ $competition->name }}</h2>
                        <p>{{ Str::limit($competition->description,180) }}</p>
                        <small>Hạn nộp: {{ $competition->submission_ends_at->format('d/m/Y H:i') }}</small>
                        <a href="{{ route('submissions.create',$competition) }}">Nộp dự án</a>
                    </section>
                </article>
            @empty
                <section class="submit-list__empty">
                    <h1>ĐÃ HẾT THỜI HẠN NỘP ĐỀ ÁN</h1>
                    <p>
                        MỌI THÔNG TIN CẦN HỖ TRỢ, QUÝ ĐƠN VỊ VUI LÒNG LIÊN HỆ:
                        <span class="submit-list__unit">THƯỜNG TRỰC BTC - VỤ HỌC SINH, SINH VIÊN - BỘ GIÁO DỤC VÀ ĐÀO TẠO</span>
                        <span class="submit-list__contact">ÔNG BÙI TIẾN DŨNG (email: <a href="mailto:btdung@moet.gov.vn">btdung@moet.gov.vn</a> Hotline BTC: <a href="tel:0913459858">091.345.9858</a> )</span>
                    </p>
                </section>
            @endforelse
        </div>
    </div>
</section>
@endsection
