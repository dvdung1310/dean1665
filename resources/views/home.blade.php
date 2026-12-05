@extends('layouts.app')
@section('title', 'Dean1665')
@section('body_class','home-background-body')
@section('content')

@if($banners->isNotEmpty())
<section class="banner-slider" data-banner-slider>
    <div class="banner-track">@foreach($banners as $banner)<article class="banner-slide banner-image-only {{ $loop->first?'active':'' }}"><img src="{{ $banner->image->url }}" alt="Banner Dean1665" @if(!$loop->first) loading="lazy" @endif></article>@endforeach</div>
    @if($banners->count()>1)<button class="banner-arrow prev" type="button" aria-label="Ảnh trước"><i class="fa-solid fa-chevron-left"></i></button><button class="banner-arrow next" type="button" aria-label="Ảnh tiếp theo"><i class="fa-solid fa-chevron-right"></i></button><div class="banner-dots">@foreach($banners as $banner)<button class="{{ $loop->first?'active':'' }}" type="button" data-banner-index="{{ $loop->index }}" aria-label="Ảnh {{ $loop->iteration }}"></button>@endforeach</div>@endif
</section>
@endif

<section class="intro-home-section">
    <div class="container intro-home-grid">
        @php($introButtonText=$siteSettings['home.intro.button_text']??'Xem thêm')
        @php($introButtonUrl=$siteSettings['home.intro.button_url']??route('about'))
        <div class="intro-home-copy">
            <span class="home-section-label">GIỚI THIỆU</span>
            <h1>{{ $siteSettings['home.intro.title']??'Kết nối giá trị Việt, hướng đến phát triển bền vững' }}</h1>
            <div class="intro-home-content">{!! nl2br(e($siteSettings['home.intro.content']??'Dean1665 xây dựng một không gian chia sẻ thông tin, câu chuyện và những giá trị tích cực.')) !!}</div>
            @if(filled($introButtonText))<a class="intro-home-link intro-home-button" href="{{ filled($introButtonUrl)?$introButtonUrl:route('about') }}">{{ $introButtonText }} <i class="fa-solid fa-arrow-right"></i></a>@endif
        </div>
        @php($introMediaType=$siteSettings['home.intro.media_type']??'image')
        @php($introVideoUrl=$siteSettings['home.intro.video_url']??'')
        @php($youtubeId=null)
        @if($introVideoUrl && preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{6,})~',$introVideoUrl,$videoMatch))@php($youtubeId=$videoMatch[1])@endif
        <div class="intro-home-media">
            @if($introMediaType==='video' && filled($introVideoUrl))
                @if($youtubeId)<iframe src="https://www.youtube.com/embed/{{ $youtubeId }}" title="Video giới thiệu" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>@else<video controls preload="metadata" src="{{ $introVideoUrl }}"></video>@endif
            @elseif(filled($siteSettings['home.intro.image_url']??null))
                <img src="{{ $siteSettings['home.intro.image_url'] }}" alt="Giới thiệu Dean1665">
            @else
                <img src="{{ asset('images/home/gt_sp.png') }}" alt="Giới thiệu Dean1665">
            @endif
        </div>
    </div>
</section>

<section class="home-values-section">
    <div class="container">
        <div class="home-section-heading"><div><span class="home-section-label">GIÁ TRỊ THEO ĐUỔI</span><h2>Điều chúng tôi luôn trân trọng</h2></div><p>Những nguyên tắc định hướng cách Dean1665 xây dựng nội dung và kết nối với cộng đồng.</p></div>
        <div class="home-values-grid">
            <article><span><i class="fa-regular fa-lightbulb"></i></span><h3>Chia sẻ kiến thức</h3><p>Nội dung rõ ràng, dễ tiếp cận và mang lại giá trị thực tế cho người đọc.</p></article>
            <article><span><i class="fa-solid fa-seedling"></i></span><h3>Phát triển bền vững</h3><p>Ưu tiên những câu chuyện và giải pháp hướng đến giá trị lâu dài.</p></article>
            <article><span><i class="fa-regular fa-handshake"></i></span><h3>Kết nối cộng đồng</h3><p>Tạo không gian để các ý tưởng tích cực được gặp gỡ và lan tỏa.</p></article>
        </div>
    </div>
</section>

<section class="home-news-section">
    <div class="container">
        <div class="home-section-heading news-heading"><div><span class="home-section-label">TIN TỨC &amp; SỰ KIỆN</span><h2>Nội dung mới nhất</h2></div><a href="{{ route('news.index') }}">Xem tất cả <i class="fa-solid fa-arrow-right"></i></a></div>
        @if($latestPosts->isNotEmpty())
        <div class="home-news-layout">
            @php($featuredPost=$latestPosts->first())
            <article class="home-news-featured">
                <a class="home-news-featured-image" href="{{ route('news.show',$featuredPost->slug) }}">@if($featuredPost->featuredImage)<img src="{{ $featuredPost->featuredImage->url }}" alt="{{ $featuredPost->title }}">@else<span><i class="fa-regular fa-newspaper"></i></span>@endif</a>
                <div><time>{{ $featuredPost->published_at->format('d/m/Y') }}</time><h3><a href="{{ route('news.show',$featuredPost->slug) }}">{{ $featuredPost->title }}</a></h3><p>{{ Str::limit($featuredPost->excerpt,170) }}</p><a class="news-read-link" href="{{ route('news.show',$featuredPost->slug) }}">Đọc bài viết <i class="fa-solid fa-arrow-right"></i></a></div>
            </article>
            <div class="home-news-list">@foreach($latestPosts->skip(1) as $post)<article><a class="home-news-list-image" href="{{ route('news.show',$post->slug) }}">@if($post->featuredImage)<img src="{{ $post->featuredImage->url }}" alt="{{ $post->title }}">@else<i class="fa-regular fa-newspaper"></i>@endif</a><div><time>{{ $post->published_at->format('d/m/Y') }}</time><h3><a href="{{ route('news.show',$post->slug) }}">{{ $post->title }}</a></h3><p>{{ Str::limit($post->excerpt,90) }}</p></div></article>@endforeach</div>
        </div>
        @else<div class="empty">Tin tức đang được cập nhật.</div>@endif
    </div>
</section>

<section class="home-contact-strip"><div class="container"><div><span class="home-section-label">KẾT NỐI CÙNG DEAN1665</span><h2>Bạn muốn tìm hiểu thêm hoặc hợp tác cùng chúng tôi?</h2></div><a href="{{ route('contact') }}">Liên hệ ngay <i class="fa-solid fa-arrow-right"></i></a></div></section>
@endsection
