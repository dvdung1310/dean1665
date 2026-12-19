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

@push('styles')
<style>
/* Ảnh bìa video: bấm vào mới tải trình phát YouTube. */
.intro-video-cover{position:relative;display:block;width:100%;height:100%;background:#000}
.intro-video-cover>span{position:absolute;inset:0;margin:auto;display:flex;align-items:center;justify-content:center;width:72px;height:50px;border-radius:12px!important;background:#f00;color:#fff;font-size:20px;transition:transform .15s}
.intro-video-cover:hover>span{transform:scale(1.08)}
/* Trên di động, khung video giữ đúng tỉ lệ 16:9 và video luôn phủ kín khung. */
@media(max-width:900px){
    .intro-home-media.is-video{position:relative;width:100%;height:auto;aspect-ratio:16/9;background:#000}
    .intro-home-media.is-video>.intro-video-cover,.intro-home-media.is-video>iframe,.intro-home-media.is-video>video{position:absolute;inset:0;width:100%;height:100%}
}
</style>
@endpush
@push('scripts')
<script>
document.querySelector('[data-youtube-id]')?.addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    const cover = event.currentTarget;
    const player = document.createElement('iframe');
    player.src = `https://www.youtube.com/embed/${cover.dataset.youtubeId}?autoplay=1&playsinline=1&rel=0`;
    player.title = 'Video giới thiệu';
    player.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
    player.referrerPolicy = 'strict-origin-when-cross-origin';
    player.allowFullscreen = true;
    cover.replaceWith(player);
    player.focus();
});
</script>
@endpush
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
        <div class="intro-home-media{{ $introMediaType==='video' && filled($introVideoUrl) ? ' is-video' : '' }}">
            @if($introMediaType==='video' && filled($introVideoUrl))
                @if($youtubeId)<a class="intro-video-cover" href="https://www.youtube.com/watch?v={{ $youtubeId }}" target="_blank" rel="noopener" data-youtube-id="{{ $youtubeId }}" aria-label="Phát video giới thiệu"><img src="https://i.ytimg.com/vi/{{ $youtubeId }}/sddefault.jpg" onerror="this.onerror=null;this.src='https://i.ytimg.com/vi/{{ $youtubeId }}/hqdefault.jpg'" alt="Video giới thiệu"><span aria-hidden="true"><i class="fa-solid fa-play"></i></span></a>@else<video controls preload="metadata" src="{{ $introVideoUrl }}"></video>@endif
            @elseif(filled($siteSettings['home.intro.image_url']??null))
                <img src="{{ $siteSettings['home.intro.image_url'] }}" alt="Giới thiệu Dean1665">
            @else
                <img src="{{ asset('images/home/gt_sp.png') }}" alt="Giới thiệu Dean1665">
            @endif
        </div>
    </div>
</section>

<section class="home-legacy" aria-labelledby="home-legacy-title">
    <div class="container home-legacy-grid">
        <div class="home-legacy-copy">
            <span class="home-legacy-label">Dấu ấn NovaEdu vì Việt Nam</span>
            <h2 id="home-legacy-title">Góp sức kiến tạo <em>thế hệ trẻ Việt Nam</em></h2>
            <p>Đề án 1665 khơi dậy tinh thần sáng tạo và khát vọng khởi nghiệp trong học sinh, sinh viên Việt Nam. NovaEdu đồng hành cùng Bộ Giáo dục và Đào tạo, các địa phương, nhà trường và doanh nghiệp để giúp các em phát triển ý tưởng, kết nối nguồn lực và đưa dự án vào thực tiễn.</p>
            <a class="home-legacy-button" href="{{ route('about') }}">Khám phá hành trình 2017 – 2026</a>
        </div>
        <figure class="home-legacy-media">
            <img src="{{ asset('images/home/dau-an-1665.webp') }}" width="790" height="460" alt="Bản đồ Việt Nam và Ngày hội Khởi nghiệp quốc gia của học sinh, sinh viên SV.STARTUP lần thứ VIII" loading="lazy">
            <figcaption>SV.STARTUP lần thứ VIII · Hà Nội, tháng 4/2026</figcaption>
        </figure>
    </div>
</section>
@push('styles')
<style>
.home-legacy{position:relative;overflow:hidden;padding:72px 0;color:#fff;background:linear-gradient(180deg,rgba(255,255,255,.035),rgba(0,0,0,.09)),linear-gradient(90deg,#051c45 0%,#082863 24%,#0b3277 50%,#0d3a87 88%,#0b3d91 100%)}
.home-legacy .home-legacy-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.04fr);align-items:center;gap:56px}
.home-legacy-label{display:inline-flex;align-items:center;gap:14px;color:#ef7424;font:700 15px/1.4 'Be Vietnam Pro',sans-serif;letter-spacing:.08em;text-transform:uppercase}
.home-legacy-label::before{content:"";width:26px;height:2px;background:currentColor}
.home-legacy h2{text-wrap:balance;margin:20px 0 26px;color:#fff;font:700 clamp(32px,3.6vw,54px)/1.24 'Be Vietnam Pro',sans-serif;letter-spacing:-.035em}
/* Ghi đè quy tắc toàn trang (một font, góc vuông) riêng cho khối này, đúng thiết kế */
#home-legacy-title em{display:block;color:#ef7424;font-family:Lora,Georgia,serif!important;font-style:italic;font-weight:600;font-size:1.02em;letter-spacing:-.01em}
.home-legacy-button{border-radius:4px!important}
.home-legacy-media img{border-radius:0!important}
.home-legacy-copy p{max-width:730px;margin:0 0 14px;color:rgba(255,255,255,.88);font:400 clamp(15px,1.15vw,18px)/1.95 'Be Vietnam Pro',sans-serif}
.home-legacy-button{display:inline-flex;align-items:center;margin-top:16px;padding:17px 22px;border-radius:4px;background:#ef7424;color:#fff;font:700 16px/1.2 'Be Vietnam Pro',sans-serif;text-decoration:none;box-shadow:0 10px 24px rgba(0,0,0,.18);transition:transform .2s,background .2s}
.home-legacy-button:hover{background:#d95c12;color:#fff;transform:translateY(-2px)}
.home-legacy-media{margin:0;text-align:right}
.home-legacy-media img{display:block;width:100%;height:auto;-webkit-mask-image:linear-gradient(90deg,transparent,#000 3%,#000 97%,transparent),linear-gradient(180deg,transparent,#000 4%,#000 96%,transparent);-webkit-mask-composite:source-in;mask-image:linear-gradient(90deg,transparent,#000 3%,#000 97%,transparent),linear-gradient(180deg,transparent,#000 4%,#000 96%,transparent);mask-composite:intersect}
.home-legacy-media figcaption{margin-top:14px;padding-right:1.5%;color:rgba(255,255,255,.78);font:400 15px/1.5 'Be Vietnam Pro',sans-serif}
@media(max-width:991px){.home-legacy{padding:52px 0}.home-legacy .home-legacy-grid{grid-template-columns:1fr;gap:32px}.home-legacy-media{text-align:center}.home-legacy-media figcaption{padding-right:0}}
@media(max-width:560px){.home-legacy{padding:40px 0}.home-legacy-label{font-size:12px;gap:10px}.home-legacy-label::before{width:18px}.home-legacy h2{margin:14px 0 18px}.home-legacy-button{width:100%;justify-content:center;padding:15px 18px;font-size:15px}.home-legacy-media figcaption{font-size:13px}}
</style>
@endpush

<section class="home-values-section home-values-v2" aria-labelledby="home-values-title">
    <div class="container">
        <header class="home-values-head">
            <span>Giá trị theo đuổi</span>
            <h2 id="home-values-title">Điều chúng tôi luôn <em>trân trọng</em></h2>
            <p>Những nguyên tắc định hướng cách Dean1665 xây dựng nội dung và kết nối với cộng đồng.</p>
        </header>
        <div class="home-values-list">
            <article class="home-value is-blue"><span class="home-value__icon"><i class="fa-regular fa-lightbulb" aria-hidden="true"></i></span><h3>Chia sẻ kiến thức</h3><p>Nội dung rõ ràng, dễ tiếp cận và mang lại giá trị thực tế cho người đọc.</p></article>
            <article class="home-value is-green"><span class="home-value__icon"><i class="fa-solid fa-seedling" aria-hidden="true"></i></span><h3>Phát triển bền vững</h3><p>Ưu tiên những câu chuyện và giải pháp hướng đến giá trị lâu dài.</p></article>
            <article class="home-value is-orange"><span class="home-value__icon"><i class="fa-regular fa-handshake" aria-hidden="true"></i></span><h3>Kết nối cộng đồng</h3><p>Tạo không gian để các ý tưởng tích cực được gặp gỡ và lan tỏa.</p></article>
        </div>
    </div>
</section>
@push('styles')
<style>
.home-values-v2{padding:76px 0 84px}
.home-values-head{max-width:720px;margin:0 auto 78px;text-align:center}
.home-values-head>span{color:#ef7424;font-size:14px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.home-values-head h2{margin:10px 0 14px;color:#0f2148;font-size:clamp(28px,3vw,40px);font-weight:800;line-height:1.25;text-wrap:balance}
.home-values-head h2 em{color:#ef7424;font-style:normal}
.home-values-head p{margin:0;color:#5b6577;font-size:16px;line-height:1.7}
.home-values-list{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:26px}
.home-value{--tone:#0b3d91;--soft:#e6edfa;position:relative;padding:72px 28px 34px;border:1px solid #eee3d8!important;border-radius:18px!important;background:#fff;text-align:center;transition:transform .25s,box-shadow .25s,border-color .25s}
.home-value.is-green{--tone:#3f8f2b;--soft:#e8f5e2}
.home-value.is-orange{--tone:#ef7424;--soft:#fff0e5}
.home-value:hover{transform:translateY(-6px);border-color:var(--tone)!important;box-shadow:0 18px 40px #0f21481f}
/* Biểu tượng lục giác, cùng hình với khung ảnh trên banner. */
.home-value__icon{position:absolute;top:-48px;left:50%;display:grid;place-items:center;width:108px;height:96px;margin-left:-54px;background:var(--soft);clip-path:polygon(25% 0,75% 0,100% 50%,75% 100%,25% 100%,0 50%)}
.home-value__icon i{display:grid;place-items:center;width:82px;height:73px;background:var(--tone);color:#fff;font-size:29px;clip-path:polygon(25% 0,75% 0,100% 50%,75% 100%,25% 100%,0 50%)}
.home-value h3{margin:0 0 10px;color:#0f2148;font-size:20px;font-weight:800;line-height:1.35}
.home-value p{max-width:300px;margin:0 auto;color:#5b6577;font-size:15px;line-height:1.7}
@media(max-width:900px){.home-values-v2{padding:52px 0 56px}.home-values-head{margin-bottom:34px}.home-values-list{grid-template-columns:minmax(0,1fr);gap:14px}.home-value{display:grid;grid-template-columns:auto minmax(0,1fr);column-gap:16px;align-content:center;padding:18px;text-align:left}.home-value__icon{position:static;grid-row:1/3;align-self:center;width:78px;height:69px;margin:0}.home-value__icon i{width:60px;height:53px;font-size:22px}.home-value h3{align-self:end;margin-bottom:4px;font-size:17px}.home-value p{max-width:none;margin:0;font-size:14px;line-height:1.6}}
@media(prefers-reduced-motion:reduce){.home-value{transition:none}.home-value:hover{transform:none}}
</style>
@endpush

@push('styles')
<style>
.home-news-v2 .news-heading{align-items:flex-end;margin-bottom:26px}
.home-news-v2 .home-section-label{color:#ef7424;font-size:14px;font-weight:700;letter-spacing:.08em}
.home-news-v2 .news-heading h2{margin:8px 0 0;color:#0f2148;font-size:clamp(26px,3vw,36px);font-weight:800;line-height:1.25}
.home-news-v2 .news-heading h2 em{color:#ef7424;font-style:normal}
.home-news-v2 .home-news-layout{align-items:stretch;gap:24px}
.home-news-v2 .home-news-featured,.home-news-v2 .home-news-list article{overflow:hidden;border:1px solid #e1e7f0!important;border-radius:14px!important;background:#fff;transition:border-color .2s,box-shadow .2s}
.home-news-v2 .home-news-featured:hover,.home-news-v2 .home-news-list article:hover{border-color:#ef7424!important;box-shadow:0 12px 28px #0f21481a}
.home-news-v2 .home-news-featured>div{padding:22px 26px 24px;background:#fff}
.home-news-v2 .home-news-featured h3{margin:8px 0;font-size:22px;font-weight:800;line-height:1.4}
.home-news-v2 .home-news-featured p{font-size:15px;line-height:1.65}
.home-news-v2 :is(.home-news-featured,.home-news-list) h3 a{color:#0f2148}
.home-news-v2 :is(.home-news-featured,.home-news-list) h3 a:hover{color:#ef7424}
.home-news-v2 .home-news-list{display:grid;grid-auto-rows:1fr;gap:16px}
.home-news-v2 .home-news-list article{display:grid;grid-template-columns:150px minmax(0,1fr);gap:0;margin:0;padding:0}
.home-news-v2 .home-news-list-image{width:100%;height:100%;min-height:118px}
.home-news-v2 .home-news-list article>div{align-self:center;padding:14px 18px}
.home-news-v2 .home-news-list h3{margin:5px 0;font-size:16px;font-weight:700;line-height:1.45}
.home-news-v2 .home-news-list p{margin:0;font-size:13.5px}
@media(min-width:901px){.home-news-v2 .home-news-featured{display:flex;flex-direction:column}.home-news-v2 .home-news-featured-image{flex:1;min-height:300px;position:relative}.home-news-v2 .home-news-featured-image img{position:absolute;inset:0}}
@media(max-width:600px){.home-news-v2 .news-heading{align-items:flex-start}.home-news-v2 .home-news-featured>div{padding:16px 18px 18px}.home-news-v2 .home-news-featured h3{font-size:19px}.home-news-v2 .home-news-list{grid-template-columns:minmax(0,1fr);gap:12px}.home-news-v2 .home-news-list article{grid-template-columns:118px minmax(0,1fr)}.home-news-v2 .home-news-list article>div{padding:12px 14px}.home-news-v2 .home-news-list h3{font-size:15px}.home-news-v2 .home-news-list p{display:none}}
</style>
@endpush
<section class="home-news-section home-news-v2">
    <div class="container">
        <div class="home-section-heading news-heading"><div><span class="home-section-label">TIN TỨC &amp; SỰ KIỆN</span><h2>Nội dung <em>mới nhất</em></h2></div><a href="{{ route('news.index') }}">Xem tất cả <i class="fa-solid fa-arrow-right"></i></a></div>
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
