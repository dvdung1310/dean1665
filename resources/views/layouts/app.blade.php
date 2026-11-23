@php
    $pageKey = request()->routeIs('news.*') ? 'news' : (request()->routeIs('contact') ? 'contact' : 'home');
    $defaultTitle = trim($__env->yieldContent('title')) ?: ($siteSettings['site.name'] ?? 'Dean1665');
    $seoTitle = filled($siteSettings["seo.$pageKey.title"] ?? null) ? $siteSettings["seo.$pageKey.title"] : $defaultTitle;
    $seoDescription = filled($siteSettings["seo.$pageKey.description"] ?? null) ? $siteSettings["seo.$pageKey.description"] : 'Dean1665.';
    $seoImage = $siteSettings["seo.$pageKey.image_url"] ?? asset('images/brand/thanhdat-logo.png');
    if (isset($post) && request()->routeIs('news.show')) { $seoTitle=$post->title; $seoDescription=$post->excerpt ?: $seoDescription; $seoImage=$post->featuredImage?->url ?: $seoImage; }
    $menuEnabled = fn ($key) => ($siteSettings["menu.$key.enabled"] ?? '1') === '1';
    $menuLabel = fn ($key, $default) => filled($siteSettings["menu.$key.label"] ?? null) ? $siteSettings["menu.$key.label"] : $default;
@endphp
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="{{ $seoDescription }}"><meta property="og:title" content="{{ $seoTitle }}"><meta property="og:description" content="{{ $seoDescription }}"><meta property="og:image" content="{{ $seoImage }}"><title>{{ $seoTitle }}</title>@vite(['resources/css/app.css','resources/js/app.js'])@stack('styles')</head><body id="top">
<header class="store-header reference-header">
    <img class="header-pattern" src="{{ asset('images/brand/header-pattern.png') }}" alt="" aria-hidden="true">
    <div class="header-brand-row container">
        <a class="header-logo-position header-logo-left" href="{{ route('home') }}">@if(filled($siteSettings['header.left_logo_url']??null))<img src="{{ $siteSettings['header.left_logo_url'] }}" alt="Logo trái">@endif</a>
        <div class="header-logo-position header-logo-right">@if(filled($siteSettings['header.right_logo_url']??null))<img src="{{ $siteSettings['header.right_logo_url'] }}" alt="Logo phải">@endif</div>
    </div>
    <nav class="store-nav header-menu"><div class="container">
        <button class="menu-toggle" aria-label="Mở menu"><i class="fa-solid fa-bars"></i></button>
        <div class="nav-links">
            <a class="home-icon {{ request()->routeIs('home')?'active':'' }}" href="{{ route('home') }}" aria-label="Trang chủ"><i class="fa-solid fa-house"></i></a>
            @if($menuEnabled('home'))<a class="{{ request()->routeIs('home')?'active':'' }}" href="{{ route('home') }}">{{ $menuLabel('home','Trang chủ') }}</a>@endif
            <a class="{{ request()->routeIs('about')?'active':'' }}" href="{{ route('about') }}">Giới thiệu</a>
            <a class="{{ request()->routeIs('honors')?'active':'' }}" href="{{ route('honors') }}">Vinh danh</a>
            @if($menuEnabled('news'))<a class="{{ request()->routeIs('news.*')?'active':'' }}" href="{{ route('news.index') }}">{{ $menuLabel('news','Tin tức') }}</a>@endif
            <a class="{{ request()->routeIs('gallery')?'active':'' }}" href="{{ route('gallery') }}">Hình ảnh</a>
            @if($menuEnabled('contact'))<a class="{{ request()->routeIs('contact')?'active':'' }}" href="{{ route('contact') }}">{{ $menuLabel('contact','Liên hệ') }}</a>@endif
            <a href="{{ route('policy') }}">Chính sách</a><a href="{{ route('login') }}">Tài khoản</a>
        </div>
    </div></nav>
</header>
<main>@yield('content')</main>
<footer class="official-footer">
    <img class="official-footer-pattern" src="{{ asset('images/brand/header-pattern.png') }}" alt="" aria-hidden="true">
    <div class="container official-footer-grid">
        <section class="official-footer-unit">
            @if(filled($siteSettings['header.left_logo_url']??null))<img class="official-footer-main-logo" src="{{ $siteSettings['header.left_logo_url'] }}" alt="Logo đơn vị">@endif
            <p>Trang thông tin giới thiệu, chia sẻ kiến thức và kết nối những giá trị tích cực hướng đến cộng đồng.</p>
            @if(filled($siteSettings['header.right_logo_url']??null))<div class="official-footer-sponsor"><img src="{{ $siteSettings['header.right_logo_url'] }}" alt="Logo đơn vị đồng hành"><span>Đơn vị đồng hành xây dựng và vận hành website</span></div>@endif
        </section>
        <section class="official-footer-info">
            <h3>CỔNG THÔNG TIN CHÍNH THỨC DEAN1665</h3>
            <p>Chịu trách nhiệm nội dung và vận hành: <strong>Ban quản trị Dean1665</strong></p>
            <p>Thông tin được cập nhật nhằm phục vụ hoạt động giới thiệu, chia sẻ và kết nối cộng đồng.</p>
            <div class="official-contact-block"><h4>Thông tin liên hệ</h4><p><i class="fa-solid fa-location-dot"></i><span>NS 30, Ngõ 50, Tổ 6 Mễ Trì Thượng, Nam Từ Liêm, Hà Nội</span></p><p><i class="fa-solid fa-phone"></i><a href="tel:0938905582">0938 905 582</a></p><p><i class="fa-regular fa-envelope"></i><a href="mailto:congtytdfoods@gmail.com">congtytdfoods@gmail.com</a></p></div>
        </section>
        <section class="official-footer-connect">
            <h3>Kết nối cùng Dean1665</h3>
            <div class="official-footer-links"><a href="{{ route('about') }}">Giới thiệu</a><a href="{{ route('news.index') }}">Tin tức &amp; Sự kiện</a><a href="{{ route('policy') }}">Chính sách</a><a href="{{ route('contact') }}">Liên hệ</a></div>
            <h4>Theo dõi chúng tôi</h4><div class="official-socials"><a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a><a href="#" aria-label="YouTube"><i class="fa-brands fa-youtube"></i></a></div>
        </section>
    </div>
    <div class="official-footer-bottom"><div class="container"><span>© {{ date('Y') }} Dean1665. Mọi quyền được bảo lưu.</span><span>Website thông tin chính thức</span></div></div>
    <a class="back-to-top" href="#top" aria-label="Lên đầu trang"><i class="fa-solid fa-chevron-up"></i></a>
</footer>
</body></html>
