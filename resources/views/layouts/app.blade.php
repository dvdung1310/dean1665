@php
    $pageKey = request()->routeIs('news.*') ? 'news' : (request()->routeIs('contact') ? 'contact' : 'home');
    $defaultTitle = trim($__env->yieldContent('title')) ?: ($siteSettings['site.name'] ?? 'Dean1665');
    $seoTitle = filled($siteSettings["seo.$pageKey.title"] ?? null) ? $siteSettings["seo.$pageKey.title"] : $defaultTitle;
    $seoDescription = filled($siteSettings["seo.$pageKey.description"] ?? null) ? $siteSettings["seo.$pageKey.description"] : 'Dean1665.';
    $seoImage = $siteSettings["seo.$pageKey.image_url"] ?? asset('images/brand/thanhdat-logo.png');
    if (isset($post) && request()->routeIs('news.show')) { $seoTitle=$post->title; $seoDescription=$post->excerpt ?: $seoDescription; $seoImage=$post->featuredImage?->url ?: $seoImage; }
    $mainMenu = json_decode($siteSettings['menu.items'] ?? '', true);
    if (!is_array($mainMenu)) $mainMenu = [
        ['id'=>'home','label'=>'Trang chủ','url'=>'/','parent_id'=>null,'enabled'=>true],
        ['id'=>'about','label'=>'Giới thiệu','url'=>'/gioi-thieu','parent_id'=>null,'enabled'=>true],
        ['id'=>'honors','label'=>'Vinh danh','url'=>'/vinh-danh','parent_id'=>null,'enabled'=>true],
        ['id'=>'news','label'=>'Tin tức','url'=>'/tin-tuc-su-kien','parent_id'=>null,'enabled'=>true],
        ['id'=>'contact','label'=>'Liên hệ','url'=>'/lien-he','parent_id'=>null,'enabled'=>true],
        ['id'=>'submissions','label'=>'Nộp bài','url'=>'/nop-bai','parent_id'=>null,'enabled'=>true],
        ['id'=>'policy','label'=>'Chính sách','url'=>'/chinh-sach','parent_id'=>null,'enabled'=>true],
        ['id'=>'account','label'=>'Tài khoản','url'=>'/tai-khoan','parent_id'=>null,'enabled'=>true],
    ];
    $mainMenu = collect($mainMenu);
    $mainMenu = $mainMenu->reject(fn($item)=>($item['id']??null)==='judging')->map(function($item){if(str_starts_with($item['id']??'','judging_competition_')){if(($item['parent_id']??null)==='judging'&&!str_starts_with($item['label']??'','Chấm thi'))$item['label']='Chấm thi - '.$item['label'];$item['parent_id']=null;}return $item;})->values();
    $excludedJudgeMenuIds = collect(json_decode($siteSettings['menu.excluded_judge_competitions'] ?? '[]', true) ?: []);
    $judgeMenuDefaults = \App\Models\Competition::where('is_active',true)->orderByDesc('submission_ends_at')->get()->map(fn($item)=>['id'=>'judging_competition_'.$item->id,'label'=>'Chấm thi - '.$item->name,'url'=>'/cham-thi/'.$item->slug,'parent_id'=>null,'enabled'=>true,'order'=>90+$item->id]);
    foreach($judgeMenuDefaults as $defaultItem)if(!$mainMenu->contains('id',$defaultItem['id'])&&!$excludedJudgeMenuIds->contains($defaultItem['id']))$mainMenu->push($defaultItem);
    $mainMenu = $mainMenu->filter(fn ($item) => (bool)($item['enabled'] ?? false))->sortBy('order')->values();
    $menuUrl = fn ($item) => blank($item['url'] ?? null) ? '#' : (preg_match('~^(https?://|#)~i', $item['url']) ? $item['url'] : url('/'.ltrim($item['url'],'/')));
    $menuActive = fn ($item) => filled($item['url'] ?? null) && !preg_match('~^https?://~i', $item['url']) && '/'.trim(request()->path(),'/') === '/'.trim($item['url'],'/');
    $breadcrumbs = [];
    if (!request()->routeIs('home')) {
        $breadcrumbs[] = ['label' => 'Trang nhất', 'url' => route('home')];

        if (request()->routeIs('news.*')) {
            $breadcrumbs[] = ['label' => 'Tin Tức', 'url' => request()->routeIs('news.show') ? route('news.index') : null];
            if (request()->routeIs('news.show') && isset($post)) $breadcrumbs[] = ['label' => $post->title, 'url' => null];
        } elseif (request()->routeIs('about')) {
            $breadcrumbs[] = ['label' => 'Giới thiệu', 'url' => null];
        } elseif (request()->routeIs('contact')) {
            $breadcrumbs[] = ['label' => 'Liên hệ', 'url' => null];
        } elseif (request()->routeIs('policy')) {
            $breadcrumbs[] = ['label' => 'Chính sách', 'url' => null];
        } elseif (request()->routeIs('submissions.*')) {
            $breadcrumbs[] = ['label' => 'Nộp bài', 'url' => request()->routeIs('submissions.create') ? route('submissions.index') : null];
            if (request()->routeIs('submissions.create') && isset($competition)) $breadcrumbs[] = ['label' => $competition->name, 'url' => null];
        } elseif (request()->routeIs('portal.*', 'account')) {
            $breadcrumbs[] = ['label' => 'Tài khoản dự thi', 'url' => request()->routeIs('portal.show') ? route('portal.projects') : null];
            if (request()->routeIs('portal.show') && isset($p)) $breadcrumbs[] = ['label' => $p->title, 'url' => null];
        }
    }
@endphp
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="description" content="{{ $seoDescription }}"><meta property="og:title" content="{{ $seoTitle }}"><meta property="og:description" content="{{ $seoDescription }}"><meta property="og:image" content="{{ $seoImage }}"><title>{{ $seoTitle }}</title>@vite(['resources/css/app.css','resources/js/app.js'])@stack('styles')</head><body id="top" class="@yield('body_class')">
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
            @foreach($mainMenu->whereNull('parent_id') as $menuItem)
                @php($children=$mainMenu->where('parent_id',$menuItem['id']))
                <div class="main-menu-item {{ $children->isNotEmpty()?'has-children':'' }}">
                    <a class="{{ $menuActive($menuItem)?'active':'' }}" href="{{ $menuUrl($menuItem) }}">{{ $menuItem['label'] }}@if($children->isNotEmpty())<i class="fa-solid fa-chevron-down"></i>@endif</a>
                    @if($children->isNotEmpty())<div class="main-submenu">@foreach($children as $child)<a class="{{ $menuActive($child)?'active':'' }}" href="{{ $menuUrl($child) }}">{{ $child['label'] }}</a>@endforeach</div>@endif
                </div>
            @endforeach
        </div>
    </div></nav>
</header>
@if(count($breadcrumbs) > 1)
<nav class="site-breadcrumb" aria-label="Đường dẫn điều hướng">
    <div class="container">
        @foreach($breadcrumbs as $breadcrumb)
            @if(!$loop->first)<span aria-hidden="true">//</span>@endif
            @if($breadcrumb['url'])
                <a href="{{ $breadcrumb['url'] }}">{{ $breadcrumb['label'] }}</a>
            @else
                <span aria-current="page">{{ $breadcrumb['label'] }}</span>
            @endif
        @endforeach
    </div>
</nav>
@endif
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
@include('submissions.assistant')
</body></html>
