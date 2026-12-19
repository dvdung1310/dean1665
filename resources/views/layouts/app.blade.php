@php
    $pageKey = request()->routeIs('news.*') ? 'news' : (request()->routeIs('contact') ? 'contact' : 'home');
    $defaultTitle = trim($__env->yieldContent('title')) ?: ($siteSettings['site.name'] ?? 'Dean1665');
    $seoTitle = filled($siteSettings["seo.$pageKey.title"] ?? null) ? $siteSettings["seo.$pageKey.title"] : $defaultTitle;
    $seoDescription = filled($siteSettings["seo.$pageKey.description"] ?? null) ? $siteSettings["seo.$pageKey.description"] : 'Dean1665.';
    $seoImage = $siteSettings["seo.$pageKey.image_url"] ?? asset('images/brand/thanhdat-logo.png');
    if (isset($post) && request()->routeIs('news.show')) { $seoTitle=$post->title; $seoDescription=$post->excerpt ?: $seoDescription; $seoImage=$post->featuredImage?->url ?: $seoImage; }
    $mainMenu = json_decode($siteSettings['menu.items'] ?? '', true);
    if (!is_array($mainMenu) || $mainMenu === []) $mainMenu = [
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
    @php
        $headerTexts=collect(\App\Models\Setting::HEADER_TEXTS)->map(fn($text,$side)=>$siteSettings["header.{$side}_text"]??$text);
        // Link của logo trái/phải; link ngoài website mở ở tab mới.
        $headerLink=function(string $side)use($siteSettings){
            $link=trim((string)($siteSettings["header.{$side}_url"]??''));
            if($link==='')return '';
            $external=!str_starts_with($link,'/')&&parse_url($link,PHP_URL_HOST)!==request()->getHost();
            return 'href="'.e(str_starts_with($link,'/')?url($link):$link).'"'.($external?' target="_blank" rel="noopener"':'');
        };
        $rightLink=$headerLink('right');
    @endphp
    <div class="header-brand-row header-partners">
        <a class="header-partner" {!! $headerLink('left') ?: 'href="'.e(route('home')).'"' !!}>
            @if(filled($siteSettings['header.brand_logo_url']??null))
            <img class="header-partner__logo is-left" src="{{ $siteSettings['header.brand_logo_url'] }}" alt="Trang chủ">
            @else
            <img class="header-partner__emblem" src="{{ asset('images/brand/quoc-huy.png') }}" alt="">
            <span class="header-partner__ministry"><b>Bộ Giáo dục và Đào tạo</b><small lang="en">Ministry of Education and Training</small></span>
            @endif
            @if(filled($headerTexts['left']))<span class="header-partner__note">{{ $headerTexts['left'] }}</span>@endif
        </a>
        <{{ $rightLink?'a':'div' }} class="header-partner" {!! $rightLink !!}>
            @if(filled($siteSettings['header.right_logo_url']??null))<img class="header-partner__logo" src="{{ $siteSettings['header.right_logo_url'] }}" alt="Logo đơn vị đồng hành">@endif
            @if(filled($headerTexts['right']))<span class="header-partner__note has-divider">{{ $headerTexts['right'] }}</span>@endif
        </{{ $rightLink?'a':'div' }}>
    </div>
    <style>
        .reference-header{background:#fbfdfb}
        .header-brand-row.header-partners{box-sizing:border-box;width:100%;max-width:1500px;height:66px;margin:0 auto;padding:0 40px;gap:24px}
        .reference-header::before{content:"";position:absolute;z-index:0;top:66px;left:0;right:0;height:1px;background:#cfdedb}
        .header-partner{display:flex;align-items:center;gap:14px;min-width:0;color:#1d3b36;text-decoration:none}
        .header-partner__emblem{flex:none;width:auto;height:46px;margin-right:-6px}
        .header-partner__ministry{display:flex;flex-direction:column;gap:3px;line-height:1.1;white-space:nowrap}
        .header-partner__ministry b{color:#0b6db7;font-size:15px;font-weight:800;text-transform:uppercase}
        .header-partner__ministry small{color:#2b2b2b;font-size:9.5px;font-weight:500;text-transform:uppercase}
        .header-partner__logo{flex:none;width:auto;max-width:150px;height:40px;object-fit:contain}
        .header-partner__logo.is-left{max-width:330px;height:46px}
        .header-partner__note{min-width:0;overflow:hidden;font-size:17px;font-weight:600;line-height:32px;text-overflow:ellipsis;white-space:nowrap}
        .header-partner__note.has-divider{margin-left:8px;padding-left:22px;border-left:1px solid #a9b8b5!important;line-height:32px}
        @media(max-width:1150px){.header-brand-row.header-partners{padding:0 20px;gap:16px}.header-partner{gap:10px}.header-partner__note{font-size:13px}.header-partner__note.has-divider{margin-left:2px;padding-left:12px}}
        @media(max-width:900px){.header-brand-row.header-partners{height:88px;padding:0 14px;gap:12px}.reference-header::before{top:88px}.header-partner__note{display:none}}
        @media(max-width:420px){.header-partner{gap:10px}.header-partner__emblem{height:38px}.header-partner__ministry b{font-size:12px}.header-partner__ministry small{font-size:7.5px}.header-partner__logo{height:34px;max-width:110px}.header-partner__logo.is-left{height:38px;max-width:200px}}
        /* Không để phần đầu trang cắt mất menu mở ra (bảng tin trên máy tính, menu trên di động). */
        .store-header.reference-header{overflow:visible!important}
        /* Thanh menu cao bằng các ô bên trong để nền màu không tràn xuống dưới. */
        .reference-header nav.store-nav.header-menu{height:auto!important}
        @media(min-width:901px){
            nav.store-nav > .container{position:relative}
            nav.store-nav .nav-links,nav.store-nav .nav-links > .news-menu-item{position:static!important}
            nav.store-nav .nav-links > .news-menu-item > .nav-megamenu{left:0!important;right:0!important;margin:0 auto!important}
        }
        /* Menu di động mở ngay dưới thanh đầu trang. */
        @media(max-width:900px){
            nav.store-nav .nav-links{top:100%!important;left:0!important;right:0!important;width:auto!important}
            nav.store-nav .nav-links.open{max-height:calc(100vh - 136px)!important;max-height:calc(100dvh - 136px)!important;overflow-y:auto!important}
        }
        /* Force overflow visible on parent containers */
        nav.store-nav,
        nav.store-nav > .container,
        nav.store-nav .nav-links {
            overflow: visible !important;
        }

        /* Keep the news preview below the standard menu item. */
        nav.store-nav .nav-links > .news-menu-item > .nav-megamenu {
            position: absolute !important;
            top: 100% !important;
            left: 0 !important;
            width: 980px !important;
            max-width: 95vw !important;
            display: grid !important;
            grid-template-columns: repeat(4, 1fr) !important;
            gap: 16px !important;
            background: white !important;
            padding: 20px !important;
            box-shadow: 0 18px 45px rgba(23, 63, 43, 0.14) !important;
            border-radius: 8px !important;
            overflow: hidden !important;
            z-index: 99999 !important;
        }

        nav.store-nav .nav-links > .news-menu-item:hover > .nav-megamenu,
        nav.store-nav .nav-links > .news-menu-item:focus-within > .nav-megamenu {
            max-height: 500px !important;
            pointer-events: auto !important;
            visibility: visible !important;
        }

        .news-menu-item > .news-mobile-submenu {
            display: none !important;
        }

        .megamenu-post-card {
            background: #f8f9fa !important;
            border-radius: 8px !important;
            overflow: hidden !important;
            transition: transform 0.2s, box-shadow 0.2s !important;
            display: flex !important;
            flex-direction: column !important;
        }

        .megamenu-post-card:hover {
            transform: translateY(-2px) !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1) !important;
        }

        .megamenu-post-image {
            width: 100% !important;
            height: 140px !important;
            overflow: hidden !important;
            background: #e9ecef !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }

        .megamenu-post-image img {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
        }

        .megamenu-post-placeholder {
            font-size: 48px !important;
            opacity: 0.3 !important;
        }

        .megamenu-post-body {
            padding: 14px !important;
            display: flex !important;
            flex-direction: column !important;
            gap: 8px !important;
            flex: 1 !important;
        }

        .megamenu-post-title {
            margin: 0 !important;
            font-size: 14px !important;
            font-weight: 600 !important;
            line-height: 1.4 !important;
        }

        .megamenu-post-title a {
            color: #212529 !important;
            text-decoration: none !important;
            display: -webkit-box !important;
            -webkit-line-clamp: 2 !important;
            -webkit-box-orient: vertical !important;
            overflow: hidden !important;
        }

        .megamenu-post-title a:hover {
            color: #0b3d91 !important;
        }

        .megamenu-post-meta {
            display: flex !important;
            flex-direction: column !important;
            gap: 4px !important;
            font-size: 11px !important;
            color: #6c757d !important;
        }

        .megamenu-post-meta time {
            font-weight: 500 !important;
        }

        .megamenu-post-link {
            color: #0b3d91 !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            text-decoration: none !important;
            margin-top: auto !important;
        }

        .megamenu-post-link:hover {
            text-decoration: underline !important;
        }

        .megamenu-empty {
            grid-column: 1 / -1 !important;
            text-align: center !important;
            padding: 40px 20px !important;
            color: #6c757d !important;
        }

        @media(max-width:1100px) {
            nav.store-nav .nav-links > .news-menu-item > .nav-megamenu {
                grid-template-columns: repeat(2, 1fr) !important;
                width: 500px !important;
            }
        }

        @media(max-width:900px) {
            nav.store-nav .nav-links > .news-menu-item > .nav-megamenu {
                display: none !important;
            }

            .news-menu-item > .news-mobile-submenu {
                display: block !important;
            }
        }
    </style>
    <nav class="store-nav header-menu"><div class="container">
        <button class="menu-toggle" aria-label="Mở menu"><i class="fa-solid fa-bars"></i></button>
        <div class="nav-links">
            <a class="home-icon {{ request()->routeIs('home')?'active':'' }}" href="{{ route('home') }}" aria-label="Trang chủ"><i class="fa-solid fa-house"></i></a>
            @foreach($mainMenu->whereNull('parent_id') as $menuItem)
                @php($children=$mainMenu->where('parent_id',$menuItem['id']))
                @if(($menuItem['id'] ?? null) === 'news')
                <div class="main-menu-item news-menu-item">
                    <a class="{{ $menuActive($menuItem)?'active':'' }}" href="{{ $menuUrl($menuItem) }}">{{ $menuItem['label'] }}@if($children->isNotEmpty())<i class="fa-solid fa-chevron-down"></i>@endif</a>
                    <div class="nav-megamenu">
                        @foreach($children as $child)<a href="{{ $menuUrl($child) }}">{{ $child['label'] }}</a>@endforeach
                        @forelse($headerRecentPosts ?? [] as $recentPost)
                            <article class="megamenu-post-card"><a href="{{ route('news.show', $recentPost->slug) }}" class="megamenu-post-image">@if($recentPost->featuredImage)<img src="{{ $recentPost->featuredImage->url }}" alt="{{ $recentPost->title }}" loading="lazy">@endif</a><div class="megamenu-post-body"><h3 class="megamenu-post-title"><a href="{{ route('news.show', $recentPost->slug) }}">{{ $recentPost->title }}</a></h3><div class="megamenu-post-meta"><time>{{ $recentPost->published_at?->format('d/m/Y H:i') }}</time></div></div></article>
                        @empty
                            <div class="megamenu-empty"><p>Chưa có bài viết mới</p></div>
                        @endforelse
                    </div>
                    @if($children->isNotEmpty())<div class="main-submenu news-mobile-submenu">@foreach($children as $child)<a class="{{ $menuActive($child)?'active':'' }}" href="{{ $menuUrl($child) }}">{{ $child['label'] }}</a>@endforeach</div>@endif
                </div>
                @else
                <div class="main-menu-item {{ $children->isNotEmpty()?'has-children':'' }}">
                    <a class="{{ $menuActive($menuItem)?'active':'' }}" href="{{ $menuUrl($menuItem) }}">{{ $menuItem['label'] }}@if($children->isNotEmpty())<i class="fa-solid fa-chevron-down"></i>@endif</a>
                    @if($children->isNotEmpty())<div class="main-submenu">@foreach($children as $child)<a class="{{ $menuActive($child)?'active':'' }}" href="{{ $menuUrl($child) }}">{{ $child['label'] }}</a>@endforeach</div>@endif
                </div>
                @endif
            @endforeach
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
@stack('scripts')
</body></html>
